<?php

declare(strict_types=1);

namespace App\TemplateEngine;

/**
 * One pass over the template that is at the same time a tiny HTML tokenizer and the {{ }} lexer.
 * The HTML state tells, for each marker, where it sits: text, a quoted attribute value (which
 * attribute of which tag), inside a tag, a comment or raw text (AC-008-04/05).
 *
 * Works on bytes and skips whole runs with strcspn (every delimiter is ASCII, so UTF-8 is safe);
 * lines and columns (1-based, columns in characters) are computed only where a marker starts.
 *
 * Tokens:
 *  - ['type' => 'text', 'value' => string]
 *  - ['type' => 'output', 'var', 'filters' => list<array{0: string, 1: string|int|float|null}>, 'line', 'col', 'ctx', 'reason']
 *  - ['type' => 'open', 'kind' => 'if'|'unless', 'var', 'line', 'col', 'ctx', 'reason']
 *  - ['type' => 'else'|'close', 'kind' (close only), 'line', 'col', 'ctx', 'reason']
 *
 * ctx: text | attr | style | src | forbidden (with reason: tag, attribute, unquoted, src, comment, raw).
 *
 * It also lists the tags it saw (elements): the sanitizer (009) uses them to tell where each
 * element or attribute it removes was written. Offsets are bytes into the scanned source.
 *  - ['end' => false, 'tag', 'at', 'selfClosing', 'attrs' => list<['name', 'at', 'value' => string|null]>]
 *  - ['end' => true, 'tag', 'at']
 */
final class Scanner
{
    /** Elements whose content is not HTML (markers there are rejected). */
    private const RAW_ELEMENTS = ['script', 'style', 'textarea', 'title', 'xmp', 'iframe', 'noembed', 'noframes', 'noscript', 'plaintext'];

    private const MAX_DIAGNOSTICS = 50;

    private const SPACE = " \t\n\r\f";

    private string $src = '';

    private int $len = 0;

    private int $pos = 0;

    // Position cache: positions are asked in increasing order.
    private int $cachePos = 0;

    private int $cacheLine = 1;

    private int $cacheLineStart = 0;

    /** @var list<array<string, mixed>> */
    private array $tokens = [];

    /** @var list<Diagnostic> */
    private array $diagnostics = [];

    private string $buffer = '';

    private string $state = 'text';

    private string $tag = '';

    private string $attr = '';

    private bool $quoted = false;

    /** True while inside an attribute value (valdq, valsq, valuq). */
    private bool $inValue = false;

    private string $valueLiteral = '';

    /** @var list<int> token indexes of markers inside the current attribute value */
    private array $valueMarkers = [];

    /** @var list<array<string, mixed>> */
    private array $elements = [];

    /** Index in $elements of the tag being read. */
    private int $element = -1;

    /** @return array{tokens: list<array<string, mixed>>, diagnostics: list<Diagnostic>, elements: list<array<string, mixed>>} */
    public function scan(string $source): array
    {
        $this->src = $source;
        $this->len = strlen($source);

        while ($this->pos < $this->len) {
            $ch = $this->src[$this->pos];
            if ($ch === '{' && ($this->src[$this->pos + 1] ?? '') === '{') {
                $this->marker();

                continue;
            }
            $this->step($ch);
        }

        if ($this->inValue) {
            $this->finishAttribute();
        }
        $this->flush();

        return ['tokens' => $this->tokens, 'diagnostics' => $this->diagnostics, 'elements' => $this->elements];
    }

    private function next(int $offset = 1): string
    {
        return $this->src[$this->pos + $offset] ?? '';
    }

    private function startsWith(string $text): bool
    {
        return strncasecmp(substr($this->src, $this->pos, strlen($text)), $text, strlen($text)) === 0;
    }

    private function isSpace(string $ch): bool
    {
        return $ch !== '' && str_contains(self::SPACE, $ch);
    }

    /** Emits $n bytes of literal output. */
    private function emit(int $n = 1): void
    {
        $text = substr($this->src, $this->pos, $n);
        $this->buffer .= $text;
        if ($this->inValue) {
            $this->valueLiteral .= $text;
        }
        $this->pos += $n;
    }

    /** Emits the run of bytes up to (not including) any of $stops; at least one byte. */
    private function emitRun(string $stops): string
    {
        $n = max(1, strcspn($this->src, $stops, $this->pos));
        $text = substr($this->src, $this->pos, $n);
        $this->emit($n);

        return $text;
    }

    private function step(string $ch): void
    {
        switch ($this->state) {
            case 'text':
                if ($ch !== '<') {
                    $this->emitRun('<{');

                    return;
                }
                if ($this->startsWith('<!--')) {
                    $this->emit(4);
                    $this->state = 'comment';

                    return;
                }
                $n1 = $this->next();
                $n2 = $this->next(2);
                // "<{{ x }}" and "</{{ x }}" would let data name a tag: the marker lands in a tag
                // state and is rejected.
                if ($n1 === '/' && (ctype_alpha($n2) || $n2 === '{')) {
                    $this->state = 'endtag';
                    $this->openElement(true);
                } elseif (ctype_alpha($n1) || ($n1 === '{' && $n2 === '{')) {
                    $this->state = 'tagname';
                    $this->tag = '';
                    $this->openElement(false);
                } elseif ($n1 === '!' || $n1 === '?') {
                    $this->state = 'bogus';
                }
                $this->emit();

                return;

            case 'tagname':
                if ($this->isSpace($ch) || $ch === '/') {
                    $this->state = 'beforeattr';
                    $this->emit();
                } elseif ($ch === '>') {
                    $this->emit();
                    $this->endStartTag();
                } else {
                    $this->tag .= strtolower($this->emitRun(self::SPACE.'/>{'));
                }

                return;

            case 'beforeattr':
                if ($ch === '>') {
                    $this->emit();
                    $this->endStartTag();
                } elseif ($this->isSpace($ch) || $ch === '/') {
                    $this->emit();
                } else {
                    $this->state = 'attrname';
                    $this->attr = '';
                    $this->elements[$this->element]['attrs'][] = ['name' => '', 'at' => $this->pos, 'value' => null];
                }

                return;

            case 'attrname':
                if ($this->isSpace($ch)) {
                    $this->state = 'afterattrname';
                    $this->emit();
                } elseif ($ch === '=') {
                    $this->state = 'beforevalue';
                    $this->emit();
                } elseif ($ch === '>') {
                    $this->emit();
                    $this->endStartTag();
                } elseif ($ch === '/') {
                    $this->state = 'beforeattr';
                    $this->emit();
                } else {
                    $this->attr .= strtolower($this->emitRun(self::SPACE.'=>/{'));
                    $this->setLastAttribute('name', $this->attr);
                }

                return;

            case 'afterattrname':
                if ($ch === '=') {
                    $this->state = 'beforevalue';
                    $this->emit();
                } elseif ($ch === '>') {
                    $this->emit();
                    $this->endStartTag();
                } elseif ($this->isSpace($ch) || $ch === '/') {
                    $this->emit();
                } else {
                    $this->state = 'attrname';
                    $this->attr = '';
                    $this->elements[$this->element]['attrs'][] = ['name' => '', 'at' => $this->pos, 'value' => null];
                }

                return;

            case 'beforevalue':
                if ($this->isSpace($ch)) {
                    $this->emit();
                } elseif ($ch === '>') {
                    $this->emit();
                    $this->endStartTag();
                } elseif ($ch === '"' || $ch === "'") {
                    $this->buffer .= $ch; // the quote is not part of the value
                    $this->pos++;
                    $this->startValue($ch === '"' ? 'valdq' : 'valsq');
                } else {
                    $this->startValue('valuq');
                }

                return;

            case 'valdq':
            case 'valsq':
                $quote = $this->state === 'valdq' ? '"' : "'";
                if ($ch === $quote) {
                    $this->finishAttribute();
                    $this->buffer .= $ch;
                    $this->pos++;
                    $this->state = 'beforeattr';
                } else {
                    $this->emitRun($quote.'{');
                }

                return;

            case 'valuq':
                if ($this->isSpace($ch) || $ch === '>') {
                    $this->finishAttribute();
                    $this->state = 'beforeattr'; // the delimiter is handled there
                } else {
                    $this->emitRun(self::SPACE.'>{');
                }

                return;

            case 'endtag':
            case 'bogus':
                if ($ch === '>') {
                    $this->emit();
                    $this->state = 'text';
                } else {
                    $run = $this->emitRun('>{');
                    if ($this->state === 'endtag' && $this->elements[$this->element]['tag'] === '' && preg_match('/^\/?([A-Za-z][^\s\/>]*)/', $run, $m)) {
                        $this->elements[$this->element]['tag'] = strtolower($m[1]);
                    }
                }

                return;

            case 'comment':
                if ($this->startsWith('-->')) {
                    $this->emit(3);
                    $this->state = 'text';
                } else {
                    $this->emitRun('-{');
                }

                return;

            case 'raw':
                if ($ch === '<' && $this->startsWith('</'.$this->tag)) {
                    $this->state = 'endtag';
                    $this->openElement(true);
                    $this->emit();
                } else {
                    $this->emitRun('<{');
                }

                return;
        }
    }

    private function startValue(string $state): void
    {
        $this->state = $state;
        $this->inValue = true;
        $this->quoted = $state !== 'valuq';
        $this->valueLiteral = '';
        $this->valueMarkers = [];
    }

    private function endStartTag(): void
    {
        $this->elements[$this->element]['tag'] = $this->tag;
        $this->elements[$this->element]['selfClosing'] = ($this->src[$this->pos - 2] ?? '') === '/';
        $this->state = in_array($this->tag, self::RAW_ELEMENTS, true) ? 'raw' : 'text';
    }

    /** Decides the context of every marker found in the attribute value that just ended. */
    private function finishAttribute(): void
    {
        $this->inValue = false;
        $this->setLastAttribute('value', $this->valueLiteral);
        if ($this->valueMarkers === []) {
            return;
        }

        $attr = $this->attr;
        [$ctx, $reason] = match (true) {
            ! $this->quoted => ['forbidden', 'unquoted'],
            in_array($attr, ['class', 'title', 'alt'], true), str_starts_with($attr, 'aria-'), str_starts_with($attr, 'data-') => ['attr', null],
            $attr === 'style' => ['style', null],
            $attr === 'src' && $this->tag === 'img' && count($this->valueMarkers) === 1 && trim($this->valueLiteral) === '' => ['src', null],
            $attr === 'src' => ['forbidden', 'src'],
            default => ['forbidden', 'attribute'],
        };

        foreach ($this->valueMarkers as $index) {
            $this->tokens[$index]['ctx'] = $ctx;
            $this->tokens[$index]['reason'] = $reason;
        }
        $this->valueMarkers = [];
    }

    private function openElement(bool $end): void
    {
        $this->elements[] = $end
            ? ['end' => true, 'tag' => '', 'at' => $this->pos]
            : ['end' => false, 'tag' => '', 'at' => $this->pos, 'selfClosing' => false, 'attrs' => []];
        $this->element = count($this->elements) - 1;
    }

    private function setLastAttribute(string $key, string $value): void
    {
        $attrs = &$this->elements[$this->element]['attrs'];
        $attrs[count($attrs) - 1][$key] = $value;
    }

    private function marker(): void
    {
        [$line, $col] = $this->position($this->pos);

        if ($this->state === 'beforevalue') {
            $this->startValue('valuq'); // <img src={{ icon_url }}> is an unquoted value
        }

        $end = strpos($this->src, '}}', $this->pos + 2);
        if ($end === false) {
            $this->error('UNCLOSED_TAG', $line, $col);
            $this->pos = $this->len;

            return;
        }

        $raw = substr($this->src, $this->pos + 2, $end - $this->pos - 2);
        $close = $end + 2;
        if (str_starts_with($raw, '{')) {
            // {{{ raw }}} from other engines.
            if (($this->src[$close] ?? '') === '}') {
                $close++;
            }
            $this->error('RAW_OUTPUT', $line, $col);
            $this->pos = $close;

            return;
        }

        $this->pos = $close;
        $inner = trim($raw);
        if (str_starts_with($inner, '!')) {
            return; // {{! comment }}
        }

        [$ctx, $reason] = match ($this->state) {
            'text' => ['text', null],
            'valdq', 'valsq', 'valuq' => ['pending', null],
            'comment', 'bogus' => ['forbidden', 'comment'],
            'raw' => ['forbidden', 'raw'],
            default => ['forbidden', 'tag'],
        };

        $token = $this->parseMarker($inner, $line, $col);
        if ($token === null) {
            return;
        }

        $this->flush();
        $this->tokens[] = $token + ['line' => $line, 'col' => $col, 'ctx' => $ctx, 'reason' => $reason];
        if ($ctx === 'pending') {
            $this->valueMarkers[] = count($this->tokens) - 1;
        }
    }

    /** @return array<string, mixed>|null */
    private function parseMarker(string $inner, int $line, int $col): ?array
    {
        if (preg_match('/^#(if|unless)\s+([A-Za-z_][A-Za-z0-9_]*)$/', $inner, $m)) {
            return ['type' => 'open', 'kind' => $m[1], 'var' => $m[2]];
        }
        if ($inner === 'else') {
            return ['type' => 'else'];
        }
        if (preg_match('/^\/(if|unless)$/', $inner, $m)) {
            return ['type' => 'close', 'kind' => $m[1]];
        }
        if (str_starts_with($inner, '#') || str_starts_with($inner, '/') || ! preg_match('/^([A-Za-z_][A-Za-z0-9_]*)(.*)$/s', $inner, $m)) {
            $this->error('SYNTAX_ERROR', $line, $col, ['text' => mb_strimwidth($inner, 0, 40, '…')]);

            return null;
        }

        $var = $m[1];
        $rest = $m[2];
        $filters = [];
        $pattern = '/\G\s*\|\s*([A-Za-z_][A-Za-z0-9_]*)(?:\s*:\s*("(?:[^"\\\\]|\\\\.)*"|-?\d+(?:\.\d+)?))?/';
        $offset = 0;
        while (preg_match($pattern, $rest, $fm, 0, $offset)) {
            $arg = null;
            if (isset($fm[2])) {
                $arg = str_starts_with($fm[2], '"')
                    ? str_replace(['\\"', '\\\\'], ['"', '\\'], substr($fm[2], 1, -1))
                    : (str_contains($fm[2], '.') ? (float) $fm[2] : (int) $fm[2]);
            }
            $filters[] = [$fm[1], $arg];
            $offset += strlen($fm[0]);
        }
        if (trim(substr($rest, $offset)) !== '') {
            $this->error('SYNTAX_ERROR', $line, $col, ['text' => mb_strimwidth($inner, 0, 40, '…')]);

            return null;
        }

        return ['type' => 'output', 'var' => $var, 'filters' => $filters];
    }

    /**
     * 1-based line and column (in characters) of byte offset $at. Offsets must not decrease.
     *
     * @return array{0: int, 1: int}
     */
    private function position(int $at): array
    {
        $newlines = substr_count($this->src, "\n", $this->cachePos, $at - $this->cachePos);
        if ($newlines > 0) {
            $this->cacheLine += $newlines;
            $this->cacheLineStart = (int) strrpos(substr($this->src, $this->cachePos, $at - $this->cachePos), "\n") + $this->cachePos + 1;
        }
        $this->cachePos = $at;

        return [$this->cacheLine, mb_strlen(substr($this->src, $this->cacheLineStart, $at - $this->cacheLineStart)) + 1];
    }

    private function flush(): void
    {
        if ($this->buffer !== '') {
            $this->tokens[] = ['type' => 'text', 'value' => $this->buffer];
            $this->buffer = '';
        }
    }

    /** @param array<string, string|int> $params */
    private function error(string $code, int $line, int $col, array $params = []): void
    {
        if (count($this->diagnostics) < self::MAX_DIAGNOSTICS) {
            $this->diagnostics[] = new Diagnostic($code, $line, $col, $params);
        }
    }
}
