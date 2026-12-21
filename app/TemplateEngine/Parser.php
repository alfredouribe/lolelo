<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\Enums\TemplateVariableType as Type;

/**
 * Scanner tokens → AST, validating everything the spec checks at compile time (AC-008-02/04/05).
 *
 * AST nodes (plain arrays, so they serialize to widgets.compiled_ast):
 *  - ['t' => 'text', 'v' => string]
 *  - ['t' => 'out', 'var' => string, 'f' => list<array{0: string, 1: string|int|float|null}>, 'ctx' => text|attr|style|src, 'k' => string]
 *  - ['t' => 'if', 'var' => string, 'neg' => bool, 'then' => list<node>, 'else' => list<node>]
 */
final class Parser
{
    public const MAX_DEPTH = 3;

    /** @var list<Diagnostic> */
    private array $diagnostics = [];

    /**
     * @param  list<array<string, mixed>>  $tokens
     * @return array{ast: list<array<string, mixed>>, diagnostics: list<Diagnostic>}
     */
    public function parse(array $tokens): array
    {
        $this->diagnostics = [];
        $root = [];
        /** @var list<array{kind: string, var: string, then: list<array<string, mixed>>, else: list<array<string, mixed>>, inElse: bool, line: int, col: int}> $stack */
        $stack = [];

        $append = function (array $node) use (&$root, &$stack): void {
            $top = count($stack) - 1;
            if ($top < 0) {
                self::push($root, $node);
            } elseif ($stack[$top]['inElse']) {
                self::push($stack[$top]['else'], $node);
            } else {
                self::push($stack[$top]['then'], $node);
            }
        };

        foreach ($tokens as $token) {
            switch ($token['type']) {
                case 'text':
                    $append(['t' => 'text', 'v' => $token['value']]);
                    break;

                case 'output':
                    $node = $this->output($token);
                    if ($node !== null) {
                        $append($node);
                    }
                    break;

                case 'open':
                    if (! $this->blockAllowed($token)) {
                        break;
                    }
                    if (! Variables::exists($token['var'])) {
                        $this->unknownVariable($token);
                    }
                    if (count($stack) >= self::MAX_DEPTH) {
                        $this->error('TOO_DEEP', $token, ['max' => self::MAX_DEPTH]);
                    }
                    $stack[] = ['kind' => $token['kind'], 'var' => $token['var'], 'then' => [], 'else' => [], 'inElse' => false, 'line' => $token['line'], 'col' => $token['col']];
                    break;

                case 'else':
                    if (! $this->blockAllowed($token)) {
                        break;
                    }
                    $top = count($stack) - 1;
                    if ($top < 0) {
                        $this->error('ELSE_OUTSIDE_BLOCK', $token);
                    } elseif ($stack[$top]['inElse']) {
                        $this->error('DUPLICATE_ELSE', $token);
                    } else {
                        $stack[$top]['inElse'] = true;
                    }
                    break;

                case 'close':
                    if (! $this->blockAllowed($token)) {
                        break;
                    }
                    $frame = array_pop($stack);
                    if ($frame === null) {
                        $this->error('UNEXPECTED_CLOSE', $token, ['kind' => $token['kind']]);
                        break;
                    }
                    if ($frame['kind'] !== $token['kind']) {
                        $this->error('MISMATCHED_CLOSE', $token, ['expected' => $frame['kind'], 'kind' => $token['kind']]);
                    }
                    $append(['t' => 'if', 'var' => $frame['var'], 'neg' => $frame['kind'] === 'unless', 'then' => $frame['then'], 'else' => $frame['else']]);
                    break;
            }
        }

        foreach (array_reverse($stack) as $frame) {
            $this->diagnostics[] = new Diagnostic('UNCLOSED_BLOCK', $frame['line'], $frame['col'], ['kind' => $frame['kind']]);
        }

        usort($this->diagnostics, fn (Diagnostic $a, Diagnostic $b) => [$a->line, $a->column] <=> [$b->line, $b->column]);

        return ['ast' => $root, 'diagnostics' => $this->diagnostics];
    }

    /**
     * @param  array<string, mixed>  $token
     * @return array<string, mixed>|null
     */
    private function output(array $token): ?array
    {
        $var = $token['var'];
        if (! Variables::exists($var)) {
            $this->unknownVariable($token);

            return null;
        }

        $type = Variables::type($var);
        $ok = true;
        foreach ($token['filters'] as [$name, $arg]) {
            if (! Filters::exists($name)) {
                $suggestion = Suggest::closest($name, Filters::names());
                $this->error('UNKNOWN_FILTER', $token, ['filter' => $name] + ($suggestion ? ['suggestion' => $suggestion] : []));
                $ok = false;

                continue;
            }
            if (! $this->argumentOk($name, $arg)) {
                $this->error('BAD_FILTER_ARGUMENT', $token, ['filter' => $name]);
                $ok = false;

                continue;
            }
            $next = Filters::outputType($name, $type, $arg);
            if ($next === null) {
                $this->error('FILTER_TYPE_MISMATCH', $token, ['filter' => $name, 'type' => $type->value]);
                $ok = false;

                continue;
            }
            $type = $next;
        }

        $ctx = $token['ctx'];
        if ($ctx === 'forbidden' || $ctx === 'pending') {
            $this->error('VARIABLE_NOT_ALLOWED_HERE', $token, ['reason' => (string) ($token['reason'] ?? 'tag')]);

            return null;
        }
        if ($ctx === 'style') {
            $filterNames = array_column($token['filters'], 0);
            if (Variables::type($var) !== Type::Number || array_diff($filterNames, Filters::STYLE_SAFE) !== []) {
                $this->error('VARIABLE_NOT_ALLOWED_HERE', $token, ['reason' => 'style']);

                return null;
            }
        }
        if ($ctx === 'src' && (! in_array($var, Variables::URL_VARIABLES, true) || $token['filters'] !== [])) {
            $this->error('VARIABLE_NOT_ALLOWED_HERE', $token, ['reason' => 'src']);

            return null;
        }

        // 'k' identifies the expression so the renderer computes repeated ones once.
        return $ok ? ['t' => 'out', 'var' => $var, 'f' => $token['filters'], 'ctx' => $ctx, 'k' => $ctx.'|'.$var.'|'.json_encode($token['filters'])] : null;
    }

    private function argumentOk(string $name, string|int|float|null $arg): bool
    {
        return match (Filters::DEFINITIONS[$name]['arg']) {
            Filters::ARG_NONE => $arg === null,
            Filters::ARG_REQUIRED => $arg !== null,
            Filters::ARG_OPTIONAL_INT => $arg === null || (is_int($arg) && $arg >= 0 && $arg <= 2),
        };
    }

    /** @param array<string, mixed> $token */
    private function blockAllowed(array $token): bool
    {
        if ($token['ctx'] === 'text') {
            return true;
        }
        $this->error('BLOCK_IN_TAG', $token);

        return false;
    }

    /** @param array<string, mixed> $token */
    private function unknownVariable(array $token): void
    {
        $suggestion = Variables::suggest($token['var']);
        $this->error('UNKNOWN_VARIABLE', $token, ['name' => $token['var']] + ($suggestion ? ['suggestion' => $suggestion] : []));
    }

    /**
     * @param  array<string, mixed>  $token
     * @param  array<string, string|int>  $params
     */
    private function error(string $code, array $token, array $params = []): void
    {
        $this->diagnostics[] = new Diagnostic($code, $token['line'], $token['col'], $params);
    }

    /**
     * Appends a node, merging adjacent text nodes.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @param  array<string, mixed>  $node
     */
    private static function push(array &$nodes, array $node): void
    {
        $last = count($nodes) - 1;
        if ($node['t'] === 'text' && $last >= 0 && $nodes[$last]['t'] === 'text') {
            $nodes[$last]['v'] .= $node['v'];

            return;
        }
        $nodes[] = $node;
    }
}
