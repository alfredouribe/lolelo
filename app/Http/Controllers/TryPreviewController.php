<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Landing\BuildTryPreview;
use App\Data\Enums\ErrorCode;
use App\Data\Enums\Locale;
use App\Data\Landing\TryPreviewRequestData;
use App\Data\Shared\ErrorData;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** POST /try/preview (try.preview, AC-006-03/05). JSON in, JSON out; 422 from the DTO rules. */
final class TryPreviewController extends Controller
{
    public function __invoke(Request $request, BuildTryPreview $build): JsonResponse
    {
        $data = TryPreviewRequestData::validateAndCreate($request->all());
        $platform = __("riot.platforms.{$data->platform->value}");

        try {
            // response()->json(): returning the Data from a POST would answer 201; the contract says 200.
            return response()->json($build->handle($data, Locale::tryFrom(App::getLocale()) ?? Locale::Es));
        } catch (RiotNotFound|NoSummonerOnPlatform) {
            $message = __('riot.errors.not_found_on', ['riotId' => "{$data->gameName}#{$data->tagLine}", 'platform' => $platform]);

            return $this->error(404, ErrorCode::RiotAccountNotFound, $message);
        } catch (RiotRateLimited $e) {
            return $this->error(503, ErrorCode::RiotRateLimited, __('riot.errors.rate_limited', ['seconds' => $e->retryAfter]), $e->retryAfter);
        } catch (RiotUnavailable) {
            return $this->error(503, ErrorCode::RiotUnavailable, __('riot.errors.unavailable'));
        }
    }

    private function error(int $status, ErrorCode $code, string $message, ?int $retryAfter = null): JsonResponse
    {
        return response()->json(new ErrorData($code, $message, $retryAfter), $status);
    }
}
