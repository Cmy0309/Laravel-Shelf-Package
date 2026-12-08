<?php

namespace PluginPlatform\Shelf\Mechanisms\Catalog\Sources;

use Illuminate\Support\Carbon;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Contracts\ShelfDiscoverSourceContract;
use PluginPlatform\Shelf\Contracts\ShelfPersonCreditsSourceContract;
use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleDetailSourceContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleSearchSourceContract;
use PluginPlatform\Shelf\DTO\CreditData;
use PluginPlatform\Shelf\DTO\ExternalRef;
use PluginPlatform\Shelf\DTO\ImageData;
use PluginPlatform\Shelf\DTO\PersonData;
use PluginPlatform\Shelf\DTO\SeasonData;
use PluginPlatform\Shelf\DTO\TitleData;
use PluginPlatform\Shelf\DTO\UnitData;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;
use Throwable;

/**
 * Bangumi 番组计划 (https://bgm.tv): main provider for anime (Chinese names and summaries, episode air dates).
 * Its public API needs no key. Subject type 2 is anime, 6 is live action.
 */
class BangumiSource implements ShelfDiscoverSourceContract, ShelfPersonCreditsSourceContract, ShelfProviderContract, ShelfTitleDetailSourceContract, ShelfTitleSearchSourceContract
{
    public const NAME = 'bangumi';

    private const API = 'https://api.bgm.tv';

    private const TYPE_ANIME = 2;

    private const TYPE_REAL = 6;

    public function __construct(
        private readonly ProviderHttpClient $http,
        private readonly SettingContract $settings,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Bangumi';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function attribution(): array
    {
        return [
            'name' => 'Bangumi 番组计划',
            'notice' => 'Anime data from Bangumi 番组计划 (bgm.tv).',
            'url' => 'https://bgm.tv',
            'logo_url' => null,
            'licence' => null,
        ];
    }

    public function imageUrl(string $path, string $kind): string
    {
        return str_starts_with($path, 'http') ? $path : 'https://lain.bgm.tv/pic/cover/l/'.ltrim($path, '/');
    }

    public function probe(): void
    {
        $this->http->getJson(self::NAME, self::API.'/v0/subjects/253', [], $this->headers());
    }

    public function externalUrl(ExternalRef $ref): ?string
    {
        return $ref->externalType === 'person' ? 'https://bgm.tv/person/'.$ref->externalId : 'https://bgm.tv/subject/'.$ref->externalId;
    }

    public function searchTitles(string $query, int $page = 1): array
    {
        $json = $this->http->postJson(self::NAME, self::API.'/v0/search/subjects?limit=20&offset='.(($page - 1) * 20), [
            'keyword' => $query,
            'filter' => ['type' => [self::TYPE_ANIME, self::TYPE_REAL]],
        ], $this->headers(), $this->cacheMinutes());

        return array_map(fn (array $row): TitleData => $this->card($row), $json['data'] ?? []);
    }

    public function discoverTabs(): array
    {
        return ['trending', 'anime_season'];
    }

    public function discover(string $tab, array $params = [], int $page = 1): array
    {
        if ($tab === 'trending') {
            if ($page > 1) {
                return [];
            }
            $items = [];
            foreach ($this->http->getJson(self::NAME, self::API.'/calendar', [], $this->headers(), $this->cacheMinutes()) as $day) {
                foreach ($day['items'] ?? [] as $row) {
                    $items[] = $this->card($row);
                }
            }
            usort($items, fn (TitleData $a, TitleData $b): int => ($b->popularity ?? 0) <=> ($a->popularity ?? 0));

            return $items;
        }

        if ($tab === 'anime_season') {
            $start = $this->seasonStart($params);
            $json = $this->http->postJson(self::NAME, self::API.'/v0/search/subjects?limit=30&offset='.(($page - 1) * 30), [
                'keyword' => '',
                'sort' => 'heat',
                'filter' => [
                    'type' => [self::TYPE_ANIME],
                    'air_date' => ['>='.$start->format('Y-m-d'), '<'.$start->copy()->addMonths(3)->format('Y-m-d')],
                ],
            ], $this->headers(), $this->cacheMinutes());

            return array_map(fn (array $row): TitleData => $this->card($row), $json['data'] ?? []);
        }

        return [];
    }

    public function fetchPersonCredits(string $externalId): array
    {
        $json = $this->http->getJson(self::NAME, self::API.'/v0/persons/'.$externalId.'/subjects', [], $this->headers(), $this->cacheMinutes());

        return array_values(array_map(fn (array $row): TitleData => $this->card($row), array_filter(
            $json,
            fn (mixed $row): bool => is_array($row) && in_array((int) ($row['type'] ?? 0), [self::TYPE_ANIME, self::TYPE_REAL], true),
        )));
    }

    public function fetchTitle(string $externalType, string $externalId): TitleData
    {
        $json = $this->http->getJson(self::NAME, self::API.'/v0/subjects/'.$externalId, [], $this->headers());
        $card = $this->card($json);

        $units = [];
        $offset = 0;
        do {
            $page = $this->http->getJson(self::NAME, self::API.'/v0/episodes', ['subject_id' => $externalId, 'limit' => 200, 'offset' => $offset], $this->headers());
            foreach ($page['data'] ?? [] as $episode) {
                $type = (int) ($episode['type'] ?? 0);
                if (!in_array($type, [0, 1], true)) {
                    continue;
                }
                $units[] = new UnitData(
                    sort: count($units) + 1,
                    unitNo: isset($episode['ep']) && $type === 0 ? (int) $episode['ep'] : null,
                    label: $type === 1 ? 'SP'.($episode['sort'] ?? '') : null,
                    name: ($episode['name_cn'] ?? '') !== '' ? $episode['name_cn'] : ($episode['name'] ?? null),
                    variant: $type === 1 ? ShelfUnitVariant::SPECIAL->value : ShelfUnitVariant::REGULAR->value,
                    releaseAt: ($episode['airdate'] ?? '') !== '' ? $episode['airdate'] : null,
                    lengthValue: !empty($episode['duration_seconds']) ? (int) $episode['duration_seconds'] : null,
                    lengthUnit: !empty($episode['duration_seconds']) ? 'second' : null,
                );
            }
            $offset += 200;
        } while (($page['total'] ?? 0) > $offset && $offset < 2000);

        $total = (int) ($json['total_episodes'] ?? $json['eps'] ?? 0) ?: null;
        $regular = array_values(array_filter($units, fn (UnitData $unit): bool => in_array($unit->variant, [ShelfUnitVariant::REGULAR, ShelfUnitVariant::REGULAR->value], true)));
        $lastDate = $regular === [] ? null : end($regular)->releaseAt;
        $first = $json['date'] ?? null;
        $status = match (true) {
            $first === null || $first > now()->format('Y-m-d') => 'upcoming',
            $total !== null && count($regular) >= $total && $lastDate !== null && $lastDate <= now()->format('Y-m-d') => 'completed',
            default => 'ongoing',
        };

        return new TitleData(
            ref: $card->ref,
            name: $card->name,
            type: $card->type,
            originalName: $card->originalName,
            names: $this->infoboxNames($json['infobox'] ?? []),
            releaseStatus: $status,
            country: (int) ($json['type'] ?? 0) === self::TYPE_ANIME ? 'JP' : null,
            language: (int) ($json['type'] ?? 0) === self::TYPE_ANIME ? 'ja' : null,
            year: $card->year,
            firstReleaseDate: $first,
            endDate: $status === 'completed' ? $lastDate : null,
            totalSeasons: 1,
            totalUnits: $total,
            summary: $card->summary,
            popularity: $card->popularity,
            rating: $card->rating,
            ratingCount: $card->ratingCount,
            genres: array_map(fn (array $tag): array => ['value' => (string) $tag['name'], 'label' => (string) $tag['name']], array_slice($json['tags'] ?? [], 0, 8)),
            seasons: [new SeasonData(
                seasonNo: 1,
                name: $card->name,
                unitCount: $total,
                releaseStatus: $status === 'completed' ? 'completed' : null,
                firstReleaseDate: $first,
                endDate: $status === 'completed' ? $lastDate : null,
                units: $units,
            )],
            credits: $this->credits($externalId),
            images: $card->images,
            detailLoaded: true,
        );
    }

    private function card(array $row): TitleData
    {
        $nameCn = (string) ($row['name_cn'] ?? '');
        $name = (string) ($row['name'] ?? '');
        $image = $row['images']['large'] ?? $row['images']['common'] ?? $row['image'] ?? null;
        $date = $row['date'] ?? $row['air_date'] ?? null;
        $type = (int) ($row['type'] ?? self::TYPE_ANIME);
        $platform = (string) ($row['platform'] ?? '');

        return new TitleData(
            ref: new ExternalRef(self::NAME, 'subject', (string) $row['id'], 'https://bgm.tv/subject/'.$row['id']),
            name: $nameCn !== '' ? $nameCn : $name,
            type: $type === self::TYPE_ANIME ? ($platform === '剧场版' ? 'movie' : 'anime') : 'drama',
            originalName: $name !== '' && $name !== $nameCn ? $name : null,
            year: is_string($date) && strlen($date) >= 4 ? (int) substr($date, 0, 4) : null,
            firstReleaseDate: is_string($date) && $date !== '' ? $date : null,
            summary: ($row['summary'] ?? '') !== '' ? $row['summary'] : null,
            popularity: isset($row['collection']['doing']) ? (float) $row['collection']['doing'] : (isset($row['rating']['total']) ? (float) $row['rating']['total'] : null),
            rating: !empty($row['rating']['score']) ? round((float) $row['rating']['score'], 1) : null,
            ratingCount: !empty($row['rating']['total']) ? (int) $row['rating']['total'] : null,
            images: is_string($image) && $image !== '' ? [new ImageData('poster', str_replace('http://', 'https://', $image))] : [],
        );
    }

    /** @return list<CreditData> voice actors of the main characters, then directors and original authors */
    private function credits(string $subjectId): array
    {
        $limit = max(0, (int) $this->settings->getSettingValueByKey('shelf_import_credit_limit', 20));
        $credits = [];
        try {
            foreach ($this->http->getJson(self::NAME, self::API.'/v0/subjects/'.$subjectId.'/characters', [], $this->headers()) as $character) {
                foreach ($character['actors'] ?? [] as $actor) {
                    if (count($credits) >= $limit) {
                        break 2;
                    }
                    $credits[] = new CreditData($this->person($actor, 'voice_actor'), 'CV', $character['name'] ?? null, count($credits));
                }
            }
            foreach ($this->http->getJson(self::NAME, self::API.'/v0/subjects/'.$subjectId.'/persons', [], $this->headers()) as $person) {
                if (in_array($person['relation'] ?? '', ['导演', '原作', '脚本', '系列构成'], true)) {
                    $credits[] = new CreditData($this->person($person, null), (string) $person['relation'], null, 1000 + count($credits));
                }
            }
        } catch (Throwable) {
            // Credits are optional.
        }

        return $credits;
    }

    private function person(array $row, ?string $role): PersonData
    {
        $image = $row['images']['medium'] ?? $row['images']['large'] ?? null;

        return new PersonData(
            ref: new ExternalRef(self::NAME, 'person', (string) $row['id'], 'https://bgm.tv/person/'.$row['id']),
            name: (string) ($row['name'] ?? ''),
            knownForRole: $role,
            image: is_string($image) && $image !== '' ? new ImageData('avatar', str_replace('http://', 'https://', $image)) : null,
        );
    }

    /** @return list<array{name: string, locale: ?string}> */
    private function infoboxNames(array $infobox): array
    {
        $names = [];
        foreach ($infobox as $item) {
            if (($item['key'] ?? '') !== '别名') {
                continue;
            }
            foreach ((array) ($item['value'] ?? []) as $alias) {
                $value = is_array($alias) ? ($alias['v'] ?? null) : $alias;
                if (is_string($value) && $value !== '') {
                    $names[] = ['name' => $value, 'locale' => null];
                }
            }
        }

        return array_slice($names, 0, 20);
    }

    private function seasonStart(array $params): Carbon
    {
        $year = (int) ($params['year'] ?? now()->year);
        $month = match ($params['season'] ?? null) {
            'spring' => 4,
            'summer' => 7,
            'fall' => 10,
            'winter' => 1,
            default => (int) (floor((now()->month - 1) / 3) * 3 + 1),
        };

        return Carbon::create($year, $month, 1)->startOfDay();
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return ['User-Agent' => 'PluginPlatformShelf/1.0 (personal non-commercial)'];
    }

    private function cacheMinutes(): int
    {
        return (int) $this->settings->getSettingValueByKey('shelf_discover_cache_minutes', 60);
    }
}
