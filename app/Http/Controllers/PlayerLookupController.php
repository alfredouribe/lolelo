<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Players\ResolvePlayer;
use App\Data\Enums\ErrorCode;
use App\Data\Players\PlayerLookupData;
use App\Data\Players\PlayerLookupQueryData;
use App\Data\Shared\ErrorData;
use App\Http\Presenters\PlayerPresenter;
use App\Models\User;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Stats\StatsReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /players/lookup (players.lookup): widget editor player search + preview (AC-003-11, AC-004-20/21). */
final class PlayerLookupController extends Controller
{
    public function __invoke(Request $request, ResolvePlayer $resolve, StatsReader $reader, PlayerPresenter $presenter): JsonResponse
    {
        [$gameName, $tagLine] = ResolvePlayer::normalize((string) $request->query('gameName', ''), (string) $request->query('tagLine', ''));

        $query = PlayerLookupQueryData::validateAndCreate([...$request->query(), 'gameName' => $gameName, 'tagLine' => $tagLine]);

        /** @var User $user */
        $user = $request->user();
        $riotId = "{$query->gameName}#{$query->tagLine}";

        try {
            $player = $resolve->handle($query->gameName, $query->tagLine, $query->platform);
        } catch (NoSummonerOnPlatform) {
            return $this->error(404, ErrorCode::RiotAccountNotFound, __('riot.errors.no_summoner', ['platform' => __("riot.platforms.{$query->platform->value}")]));
        } catch (RiotNotFound) {
            return $this->error(404, ErrorCode::RiotAccountNotFound, __('riot.errors.not_found', ['riotId' => $riotId]));
        } catch (RiotRateLimited $e) {
            return $this->error(503, ErrorCode::RiotRateLimited, __('riot.errors.rate_limited', ['seconds' => $e->retryAfter]), $e->retryAfter);
        } catch (RiotUnavailable) {
            return $this->error(503, ErrorCode::RiotUnavailable, __('riot.errors.unavailable'));
        }

        $result = $reader->read($player, $query->queue, $query->locale ?? $user->locale);

        return response()->json(new PlayerLookupData(
            player: $presenter->data($player),
            status: $result->status,
            variables: $result->variables,
        ));
    }

    private function error(int $status, ErrorCode $code, string $message, ?int $retryAfter = null): JsonResponse
    {
        return response()->json(new ErrorData($code, $message, $retryAfter), $status);
    }
}
