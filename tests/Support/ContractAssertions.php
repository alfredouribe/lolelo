<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\Shared\SharedPropsData;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contract assertions (specs/features/000-foundations/tasks.md, C-CON-1).
 *
 * A payload "matches" a DTO when DTO::from(payload)->toArray() gives back exactly
 * the same payload: same keys (camelCase), no extra or missing fields, explicit nulls,
 * enum values as strings. That is what the generated TS types promise the frontend.
 *
 *   $response->assertInertiaPropsMatch(DashboardPageData::class, 'Dashboard/Index');
 *   $response->assertInertiaPropsMatch(null, 'Legal/Terms');   // page without own props
 *   $response->assertJsonMatchesDto(VariablesPreviewData::class);
 */
final class ContractAssertions
{
    /** Shared props that are not part of SharedPropsData. */
    public const NON_DTO_SHARED = ['ziggy', 'errors'];

    public static function register(): void
    {
        TestResponse::macro('assertInertiaPropsMatch', function (?string $dto, ?string $component = null): TestResponse {
            /** @var TestResponse<Response> $this */
            $page = $this->viewData('page');
            Assert::assertIsArray($page, 'Not an Inertia response.');

            if ($component !== null) {
                Assert::assertSame($component, $page['component'], 'Unexpected Inertia component.');
            }

            $props = $page['props'];
            $sharedKeys = ContractAssertions::sharedKeys();

            $shared = array_intersect_key($props, array_flip($sharedKeys));
            ContractAssertions::assertMatchesDto(SharedPropsData::class, $shared, 'shared props');

            $own = array_diff_key($props, array_flip([...$sharedKeys, ...ContractAssertions::NON_DTO_SHARED]));

            if ($dto === null) {
                Assert::assertSame([], $own, 'Page should not have its own props.');
            } else {
                ContractAssertions::assertMatchesDto($dto, $own, $page['component']);
            }

            return $this;
        });

        TestResponse::macro('assertJsonMatchesDto', function (string $dto): TestResponse {
            /** @var TestResponse<Response> $this */
            $json = $this->json();
            Assert::assertIsArray($json, 'Response is not a JSON object.');
            ContractAssertions::assertMatchesDto($dto, $json, $dto);

            return $this;
        });
    }

    /**
     * @param  class-string<Data>  $dto
     * @param  array<string, mixed>  $payload
     */
    public static function assertMatchesDto(string $dto, array $payload, string $label): void
    {
        try {
            $roundTrip = $dto::from($payload)->toArray();
        } catch (\Throwable $e) {
            Assert::fail("{$label} cannot be built as {$dto}: {$e->getMessage()}");
        }

        Assert::assertEquals(
            self::sortKeys($roundTrip),
            self::sortKeys($payload),
            "{$label} does not match {$dto} (missing/extra keys or wrong types).",
        );
    }

    /** @return list<string> */
    public static function sharedKeys(): array
    {
        return array_map(
            fn (\ReflectionParameter $p): string => $p->getName(),
            (new \ReflectionClass(SharedPropsData::class))->getConstructor()?->getParameters() ?? [],
        );
    }

    private static function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sortKeys(...), $value);
    }
}
