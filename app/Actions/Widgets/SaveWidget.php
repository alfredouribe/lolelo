<?php

declare(strict_types=1);

namespace App\Actions\Widgets;

use App\Actions\Players\ResolvePlayer;
use App\CustomCode\CompiledCustomCode;
use App\Data\Enums\WidgetMode;
use App\Data\Widgets\WidgetUpsertData;
use App\Models\Player;
use App\Models\Template;
use App\Models\User;
use App\Models\Widget;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Support\Widgets\PublicToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * widgets.store / widgets.update (AC-004-09..11, AC-004-22/23, BR-004-1..4). The player is resolved
 * from the Riot ID when saving; Riot failures become field errors (gameName / platform / riot) and
 * nothing is saved. Keeping the same Riot ID on update never calls Riot.
 *
 * CR-004 (007): mode = custom saves the user's code through SaveCustomCode (compiled and sanitized
 * by 008/009) and leaves template_id null. Saving in template mode keeps the code, so switching
 * back finds it (AC-007-03). warnings() tells how many sanitizer warnings the last save had.
 */
final class SaveWidget
{
    private int $warnings = 0;

    public function __construct(
        private readonly ResolvePlayer $resolve,
        private readonly SaveCustomCode $code,
    ) {}

    public function warnings(): int
    {
        return $this->warnings;
    }

    /** @throws ValidationException */
    public function create(User $user, WidgetUpsertData $data): Widget
    {
        if ($user->widgets()->count() >= Widget::MAX_PER_USER) {
            throw ValidationException::withMessages([
                'widget' => __('widgets.errors.limit_reached', ['max' => Widget::MAX_PER_USER]),
            ]);
        }

        $compiled = $this->compile($data);
        $template = $this->template($data);
        $player = $this->player($data);

        $widget = new Widget($this->attributes($data, $template, $player));
        $widget->public_token = PublicToken::generate();
        $widget->user()->associate($user);

        return $this->persist($widget, $data, $compiled);
    }

    /** @throws ValidationException */
    public function update(Widget $widget, WidgetUpsertData $data): Widget
    {
        $compiled = $this->compile($data);
        $template = $this->template($data);
        $player = $this->samePlayer($widget->player, $data) ? $widget->player : $this->player($data);

        // public_token is never touched here (BR-004-4).
        $widget->fill($this->attributes($data, $template, $player));

        return $this->persist($widget, $data, $compiled);
    }

    /** @throws ValidationException */
    private function compile(WidgetUpsertData $data): ?CompiledCustomCode
    {
        $this->warnings = 0;

        return $data->mode === WidgetMode::Custom ? $this->code->compile($data) : null;
    }

    private function persist(Widget $widget, WidgetUpsertData $data, ?CompiledCustomCode $compiled): Widget
    {
        DB::transaction(function () use ($widget, $data, $compiled): void {
            $codeChanged = $compiled !== null && $this->code->apply($widget, $data, $compiled);
            $widget->save();

            if ($codeChanged) {
                $this->code->recordRevision($widget);
            }
        });

        $this->warnings = $compiled !== null ? count($compiled->warnings()) : 0;

        return $widget;
    }

    /** @return array<string, mixed> */
    private function attributes(WidgetUpsertData $data, ?Template $template, Player $player): array
    {
        return [
            'name' => $data->name,
            'player_id' => $player->id,
            'template_id' => $template?->id,
            'queue' => $data->queue,
            'config' => $data->config,
            'is_active' => $data->isActive,
        ];
    }

    /** Null in custom mode (BR-007-1: no template means custom code). */
    private function template(WidgetUpsertData $data): ?Template
    {
        if ($data->mode === WidgetMode::Custom) {
            return null;
        }

        return Template::where('slug', $data->templateSlug?->value)->where('is_system', true)->first()
            ?? throw ValidationException::withMessages(['templateSlug' => __('widgets.errors.template')]);
    }

    private function samePlayer(Player $player, WidgetUpsertData $data): bool
    {
        return $player->platform === $data->platform
            && mb_strtolower($player->riot_id) === mb_strtolower("{$data->gameName}#{$data->tagLine}");
    }

    private function player(WidgetUpsertData $data): Player
    {
        try {
            return $this->resolve->handle($data->gameName, $data->tagLine, $data->platform, lookedUp: false);
        } catch (NoSummonerOnPlatform) {
            $error = ['platform' => __('riot.errors.no_summoner', ['platform' => __("riot.platforms.{$data->platform->value}")])];
        } catch (RiotNotFound) {
            $error = ['gameName' => __('riot.errors.not_found', ['riotId' => "{$data->gameName}#{$data->tagLine}"])];
        } catch (RiotRateLimited $e) {
            $error = ['riot' => __('riot.errors.rate_limited', ['seconds' => $e->retryAfter])];
        } catch (RiotUnavailable) {
            $error = ['riot' => __('riot.errors.unavailable')];
        }

        throw ValidationException::withMessages($error);
    }
}
