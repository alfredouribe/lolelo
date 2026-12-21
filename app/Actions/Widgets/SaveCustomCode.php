<?php

declare(strict_types=1);

namespace App\Actions\Widgets;

use App\CustomCode\CompileCustomCode;
use App\CustomCode\CompiledCustomCode;
use App\Data\Enums\CodeSource;
use App\Data\Widgets\WidgetUpsertData;
use App\Models\Widget;
use App\Models\WidgetCodeRevision;
use Illuminate\Validation\ValidationException;

/**
 * The code side of saving a custom widget (AC-007-10/13, AC-007-02):
 *
 * - compile(): the kill switch, then the 008/009 pipeline; errors become 422 on customHtml /
 *   customCss, one "L{line}:C{col} message" per line (Inertia keeps one message per field).
 * - apply(): original + compiled code on the model; code_revision goes up when the code changes
 *   or the widget turns custom (it is the templateVersion that reloads OBS).
 * - recordRevision(): after the save, one revision per code change, the last 20 kept.
 */
final class SaveCustomCode
{
    public function __construct(private readonly CompileCustomCode $compiler) {}

    /** @throws ValidationException */
    public function compile(WidgetUpsertData $data): CompiledCustomCode
    {
        if (! config('custom_code.enabled')) {
            throw ValidationException::withMessages(['widget' => __('widgets.errors.custom_code_disabled')]);
        }

        $compiled = $this->compiler->handle((string) $data->customHtml, (string) $data->customCss);

        if (! $compiled->ok()) {
            $messages = [];
            foreach ($compiled->errors() as $error) {
                $field = $error->source === CodeSource::Css ? 'customCss' : 'customHtml';
                $messages[$field][] = $error->toBagMessage();
            }

            throw ValidationException::withMessages(array_map(fn (array $lines) => implode("\n", $lines), $messages));
        }

        return $compiled;
    }

    /** @return bool whether the code changed (a revision is due) */
    public function apply(Widget $widget, WidgetUpsertData $data, CompiledCustomCode $compiled): bool
    {
        $html = (string) $data->customHtml;
        $css = (string) $data->customCss;
        $wasCustom = $widget->exists && $widget->getOriginal('template_id') === null;
        $changed = ! $widget->exists || $widget->custom_html !== $html || $widget->custom_css !== $css;

        $widget->forceFill([
            'custom_html' => $html,
            'custom_css' => $css,
            'compiled_html' => $compiled->html,
            'compiled_css' => $compiled->css,
            'compiled_ast' => $compiled->template?->toArray(),
        ]);

        if ($changed || ! $wasCustom) {
            $widget->code_revision = ($widget->code_revision ?? 0) + 1;
        }

        return $changed;
    }

    public function recordRevision(Widget $widget): void
    {
        $widget->codeRevisions()->create([
            'custom_html' => (string) $widget->custom_html,
            'custom_css' => (string) $widget->custom_css,
            'size_bytes' => strlen((string) $widget->custom_html) + strlen((string) $widget->custom_css),
        ]);

        $keep = $widget->codeRevisions()->orderByDesc('id')->limit(WidgetCodeRevision::KEEP)->pluck('id');
        $widget->codeRevisions()->whereNotIn('id', $keep)->delete();
    }
}
