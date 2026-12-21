<?php

declare(strict_types=1);

namespace App\Actions\Widgets;

use App\Actions\Players\ResolvePlayer;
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
use Illuminate\Validation\ValidationException;

/**
 * widgets.store / widgets.update (AC-004-09..11, AC-004-22/23, BR-004-1..4). The player is resolved
 * from the Riot ID when saving; Riot failures become field errors (gameName / platform / riot) and
 * nothing is saved. Keeping the same Riot ID on update never calls Riot.
 */
final class SaveWidget
{
    public function __construct(private readonly ResolvePlayer $resolve) {}

    /** @throws ValidationException */
    public function create(User $user, WidgetUpsertData $data): Widget
    {
        if ($user->widgets()->count() >= Widget::MAX_PER_USER) {
            throw ValidationException::withMessages([
                'widget' => __('widgets.errors.limit_reached', ['max' => Widget::MAX_PER_USER]),
            ]);
        }

        $template = $this->template($data);
        $player = $this->player($data);

        $widget = new Widget($this->attributes($data, $template, $player));
        $widget->public_token = PublicToken::generate();
        $user->widgets()->save($widget);

        return $widget;
    }

    /** @throws ValidationException */
    public function update(Widget $widget, WidgetUpsertData $data): Widget
    {
        $template = $this->template($data);
        $player = $this->samePlayer($widget->player, $data) ? $widget->player : $this->player($data);

        // public_token is never touched here (BR-004-4).
        $widget->update($this->attributes($data, $template, $player));

        return $widget;
    }

    /** @return array<string, mixed> */
    private function attributes(WidgetUpsertData $data, Template $template, Player $player): array
    {
        return [
            'name' => $data->name,
            'player_id' => $player->id,
            'template_id' => $template->id,
            'queue' => $data->queue,
            'config' => $data->config,
            'is_active' => $data->isActive,
        ];
    }

    private function template(WidgetUpsertData $data): Template
    {
        return Template::where('slug', $data->templateSlug->value)->where('is_system', true)->first()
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
