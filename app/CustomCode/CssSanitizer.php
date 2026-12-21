<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;
use App\TemplateEngine\Diagnostic;
use Sabberworm\CSS\CSSList\AtRuleBlockList;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\KeyFrame;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\Position\Positionable;
use Sabberworm\CSS\Property\Declaration;
use Sabberworm\CSS\RuleSet\DeclarationBlock;
use Sabberworm\CSS\Settings;
use Sabberworm\CSS\Value\CSSFunction;
use Sabberworm\CSS\Value\CSSString;
use Sabberworm\CSS\Value\URL;
use Sabberworm\CSS\Value\ValueList;
use Throwable;

/**
 * Allow-list CSS sanitizer on a real parser, never regex over the source (AC-009-05..09).
 *
 * - Keeps style rules, @media, @supports and @keyframes; drops every other at-rule.
 * - Drops a declaration whose property or value could run code or load something not allowed
 *   (expression(), behavior, -moz-binding, javascript:, url()/image-set() off UrlPolicy).
 * - position: fixed becomes absolute (the widget cannot pin itself to the page).
 * - Scopes every selector under #w, the widget container; html, body and :root become #w.
 *
 * Every removal or change is a positioned warning; going over a limit is an error.
 */
final class CssSanitizer
{
    public const MAX_RULES = 2000;

    public const MAX_KEYFRAMES = 200;

    public const SCOPE = '#w';

    private const KEPT_AT_RULES = ['media', 'supports'];

    private const FORBIDDEN_PROPERTIES = ['behavior', '-ms-behavior', '-moz-binding'];

    /** Functions that run code or pull in other documents. */
    private const FORBIDDEN_FUNCTIONS = ['expression', 'element', '-moz-element', 'paint', 'src', 'javascript'];

    private const IMAGE_SET = ['image-set', '-webkit-image-set'];

    /** Text that must never survive in a declaration, after escapes are decoded. */
    private const FORBIDDEN_TEXT = ['expression(', 'javascript:', 'vbscript:', 'behavior', '-moz-binding', '@import'];

    /** @var list<Diagnostic> */
    private array $diagnostics = [];

    private int $rules = 0;

    private int $keyframes = 0;

    /** @var list<int> character offset where each line starts (index 0 = line 1) */
    private array $lineStarts = [0];

    /** A whole stylesheet: the CSS tab of the editor. */
    public function stylesheet(string $css): SanitizedCss
    {
        $this->diagnostics = [];
        $this->rules = 0;
        $this->keyframes = 0;
        $this->lineStarts = [0];
        foreach (explode("\n", $css) as $index => $line) {
            $this->lineStarts[$index + 1] = $this->lineStarts[$index] + mb_strlen($line) + 1;
        }

        $max = (int) config('custom_code.max_css_bytes');
        if (strlen($css) > $max) {
            return new SanitizedCss('', [$this->error('TOO_LARGE', 1, 1, ['max' => intdiv($max, 1024)])]);
        }

        $document = $this->parse($css);
        if ($document === null) {
            return new SanitizedCss('', [$this->error('CSS_INVALID', 1, 1)]);
        }

        $this->sanitizeList($document, false);

        if ($this->rules > self::MAX_RULES) {
            $this->diagnostics[] = $this->error('CSS_TOO_MANY_RULES', 1, 1, ['max' => self::MAX_RULES]);
        }
        if ($this->keyframes > self::MAX_KEYFRAMES) {
            $this->diagnostics[] = $this->error('CSS_TOO_MANY_KEYFRAMES', 1, 1, ['max' => self::MAX_KEYFRAMES]);
        }

        return new SanitizedCss(self::closeSafe($document->render(OutputFormat::createCompact())), $this->diagnostics);
    }

    /**
     * The value of a style attribute (AC-009-03): declarations only, nothing to scope. Positions
     * of its diagnostics are relative to the value; the caller places them on the attribute.
     */
    public function declarations(string $value): SanitizedCss
    {
        $this->diagnostics = [];
        $this->lineStarts = [0];

        $document = $this->parse('x{'.$value.'}');
        $blocks = $document?->getContents() ?? [];
        $block = $blocks[0] ?? null;

        if (! $block instanceof DeclarationBlock) {
            return new SanitizedCss('', $this->diagnostics);
        }

        $this->sanitizeDeclarations($block);
        $css = implode('', array_map(
            fn (Declaration $declaration) => $declaration->render(OutputFormat::createCompact()),
            $block->getDeclarations(),
        ));

        return new SanitizedCss(rtrim(self::closeSafe($css), ';'), $this->diagnostics);
    }

    private function parse(string $css): ?CSSList
    {
        try {
            return (new Parser($css, Settings::create()->withMultibyteSupport(true)->withLenientParsing(true)))->parse();
        } catch (Throwable) {
            return null;
        }
    }

    private function sanitizeList(CSSList $list, bool $inKeyframes): void
    {
        foreach ($list->getContents() as $item) {
            if ($item instanceof DeclarationBlock) {
                if (! $inKeyframes) {
                    $this->rules++;
                    if (! $this->scopeSelectors($item)) {
                        $list->remove($item);

                        continue;
                    }
                }
                $this->sanitizeDeclarations($item);

                continue;
            }

            if ($item instanceof KeyFrame && ! $inKeyframes) {
                $this->keyframes++;
                if (preg_match('/^-?[A-Za-z_][\w-]*$/', $item->getAnimationName()) === 1) {
                    $this->sanitizeList($item, true);

                    continue;
                }
            }

            if ($item instanceof AtRuleBlockList && ! $inKeyframes
                && in_array(strtolower($item->atRuleName()), self::KEPT_AT_RULES, true)
                && $this->safeAtRuleArguments($item->atRuleArgs())) {
                $this->sanitizeList($item, false);

                continue;
            }

            $name = method_exists($item, 'atRuleName') ? strtolower((string) $item->atRuleName()) : 'rule';
            $line = $item instanceof Positionable ? $item->getLineNumber() : null;
            $this->diagnostics[] = $this->warning('CSS_REMOVED_AT_RULE', $line ?? 1, 1, ['name' => $name]);
            $list->remove($item);
        }
    }

    private function safeAtRuleArguments(string $arguments): bool
    {
        $decoded = strtolower(self::decodeEscapes($arguments));

        return preg_match('/[{};@\\\\]|url\(|image-set\(|expression\(/', $decoded) !== 1;
    }

    /** False if no selector of the block can be scoped (the block is then dropped). */
    private function scopeSelectors(DeclarationBlock $block): bool
    {
        $scoped = [];
        foreach ($block->getSelectors() as $selector) {
            $text = $selector->getSelector();
            $result = self::scope($text);
            if ($result === null) {
                $this->diagnostics[] = $this->warning('CSS_REMOVED_SELECTOR', $block->getLineNumber() ?? 1, 1, ['selector' => mb_strimwidth(trim($text), 0, 60, '…')]);

                continue;
            }
            $scoped[] = $result;
        }

        if ($scoped === []) {
            return false;
        }

        $block->setSelectors($scoped);

        return true;
    }

    /** "body .a" → "#w .a", ".a" → "#w .a"; null if the selector cannot be confined to #w. */
    public static function scope(string $selector): ?string
    {
        $selector = trim($selector);
        if ($selector === '' || preg_match('/[{};<@]/', $selector) === 1) {
            return null;
        }
        $decoded = strtolower(self::decodeEscapes($selector));
        foreach ([...self::FORBIDDEN_TEXT, 'url(', 'image-set('] as $needle) {
            if (str_contains($decoded, $needle)) {
                return null;
            }
        }

        $root = '/^(?:html|body|:root)(?![\w-])(?:\s*>?\s*(?:html|body)(?![\w-]))*/i';
        $scoped = preg_match($root, $selector, $m) === 1
            ? self::SCOPE.substr($selector, strlen($m[0]))
            : self::SCOPE.' '.$selector;

        // A root anywhere else ("p body", ":not(:root)") cannot be rewritten safely.
        if (preg_match('/(?:^|[\s>+~(,])(?:html|body)(?![\w-])|:root/i', substr($scoped, strlen(self::SCOPE))) === 1) {
            return null;
        }

        return $scoped;
    }

    private function sanitizeDeclarations(DeclarationBlock $block): void
    {
        foreach ($block->getDeclarations() as $declaration) {
            $reason = $this->rejectReason($declaration);
            $line = $declaration->getLineNumber() ?? 1;
            $column = $this->column($declaration);
            $property = strtolower($declaration->getPropertyName());

            if ($reason !== null) {
                $this->diagnostics[] = $this->warning('CSS_REMOVED_DECLARATION', $line, $column, ['property' => $property, 'reason' => "css_{$reason}"]);
                $block->removeDeclaration($declaration);

                continue;
            }

            $value = $declaration->getValue();
            if ($property === 'position' && is_string($value) && strtolower($value) === 'fixed') {
                $declaration->setValue('absolute');
                $this->diagnostics[] = $this->warning('CSS_POSITION_FIXED', $line, $column);
            }
        }
    }

    /**
     * The parser gives the offset in the whole stylesheet right after the property name; the
     * editor wants the column where the name starts.
     */
    private function column(Declaration $declaration): int
    {
        $offset = ($declaration->getColumnNumber() ?? 0) - mb_strlen($declaration->getPropertyName());
        $lineStart = $this->lineStarts[($declaration->getLineNumber() ?? 1) - 1] ?? 0;

        return max(1, $offset - $lineStart + 1);
    }

    /** Why a declaration must go (a key of template.reasons.css_*), or null to keep it. */
    private function rejectReason(Declaration $declaration): ?string
    {
        $property = strtolower($declaration->getPropertyName());
        if (preg_match('/^(?:--[A-Za-z0-9_-]+|-?[a-z][a-z0-9-]*)$/', $property) !== 1 || in_array($property, self::FORBIDDEN_PROPERTIES, true)) {
            return 'property';
        }

        $urls = [];
        if (! $this->inspectValue($declaration->getValue(), $urls, false)) {
            return 'script';
        }

        $text = strtolower(self::decodeEscapes($declaration->render(OutputFormat::createCompact())));
        foreach (self::FORBIDDEN_TEXT as $needle) {
            if (str_contains($text, $needle)) {
                return 'script';
            }
        }

        // Every url( in the output must be one the parser saw as a URL and checked.
        $urlValues = count(array_filter($urls, fn (array $url) => $url[0] === 'url'));
        if (substr_count($text, 'url(') !== $urlValues) {
            return 'url';
        }
        foreach (array_column($urls, 1) as $url) {
            if (! UrlPolicy::allows($url)) {
                return 'url';
            }
        }

        return null;
    }

    /**
     * Collects URLs to check (url() and the strings of image-set()); false on a forbidden function.
     *
     * @param  list<array{0: 'url'|'string', 1: string}>  $urls
     */
    private function inspectValue(mixed $value, array &$urls, bool $inImageSet): bool
    {
        if ($value instanceof URL) {
            $urls[] = ['url', $value->getURL()->getString()];

            return true;
        }

        if ($value instanceof CSSString) {
            if ($inImageSet) {
                $urls[] = ['string', $value->getString()];
            }

            return true;
        }

        if ($value instanceof CSSFunction) {
            $name = strtolower(self::decodeEscapes($value->getName()));
            if (in_array($name, self::FORBIDDEN_FUNCTIONS, true)) {
                return false;
            }
            $inImageSet = $inImageSet || in_array($name, self::IMAGE_SET, true);
        }

        if ($value instanceof ValueList) {
            foreach ($value->getListComponents() as $component) {
                if (! $this->inspectValue($component, $urls, $inImageSet)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** CSS escapes ("\75", "\(") back to characters, to look at what the browser will see. */
    public static function decodeEscapes(string $css): string
    {
        return (string) preg_replace_callback(
            '/\\\\(?:([0-9a-fA-F]{1,6})[ \t\n\r\f]?|(.))/su',
            fn (array $m) => $m[1] !== '' ? (mb_chr((int) hexdec($m[1])) ?: '') : $m[2],
            $css,
        );
    }

    /** The CSS lives in a <style> element of the frame document: nothing may close it. */
    private static function closeSafe(string $css): string
    {
        return str_replace('</', '<\/', $css);
    }

    /** @param array<string, string|int> $params */
    private function warning(string $code, int $line, int $column, array $params = []): Diagnostic
    {
        return new Diagnostic($code, $line, $column, $params, DiagnosticSeverity::Warning, CodeSource::Css);
    }

    /** @param array<string, string|int> $params */
    private function error(string $code, int $line, int $column, array $params = []): Diagnostic
    {
        return new Diagnostic($code, $line, $column, $params, DiagnosticSeverity::Error, CodeSource::Css);
    }
}
