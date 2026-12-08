<?php

namespace PluginPlatform\Shelf\Mechanisms\Catalog\Sources;

use PluginPlatform\Core\Mechanisms\Html\Services\HtmlSanitizer;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Contracts\ShelfDiscoverSourceContract;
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
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;

/**
 * AniList (https://anilist.co, GraphQL): exact episode airing times and banner images for anime; MyAnimeList ids
 * as cross ids. No key needed; free for non-commercial use.
 */
class AniListSource implements ShelfDiscoverSourceContract, ShelfProviderContract, ShelfTitleDetailSourceContract, ShelfTitleSearchSourceContract
{
    public const NAME = 'anilist';

    private const API = 'https://graphql.anilist.co';

    private const CARD_FIELDS = 'id idMal title { romaji english native } startDate { year month day } coverImage { extraLarge large } bannerImage format status episodes popularity averageScore countryOfOrigin description(asHtml: false)';

    public function __construct(
        private readonly ProviderHttpClient $http,
        private readonly SettingContract $settings,
        private readonly HtmlSanitizer $htmlSanitizer,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'AniList';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function attribution(): array
    {
        return [
            'name' => 'AniList',
            'notice' => 'Anime schedules and images from AniList (anilist.co).',
            'url' => 'https://anilist.co',
            'logo_url' => null,
            'licence' => 'AniList API Terms of Use (non-commercial)',
        ];
    }

    public function imageUrl(string $path, string $kind): string
    {
        return $path;
    }

    public function probe(): void
    {
        $this->query('query { Media(id: 1, type: ANIME) { id } }', [], 0);
    }

    public function externalUrl(ExternalRef $ref): ?string
    {
        return 'https://anilist.co/anime/'.$ref->externalId;
    }

    public function searchTitles(string $query, int $page = 1): array
    {
        $json = $this->query('query ($search: String, $page: Int) { Page(page: $page, perPage: 20) { media(search: $search, type: ANIME) { '.self::CARD_FIELDS.' } } }', ['search' => $query, 'page' => $page]);

        return array_map(fn (array $row): TitleData => $this->card($row), $json['data']['Page']['media'] ?? []);
    }

    public function discoverTabs(): array
    {
        return ['trending', 'anime_season'];
    }

    public function discover(string $tab, array $params = [], int $page = 1): array
    {
        if ($tab === 'trending') {
            $json = $this->query('query ($page: Int) { Page(page: $page, perPage: 30) { media(type: ANIME, sort: TRENDING_DESC) { '.self::CARD_FIELDS.' } } }', ['page' => $page]);
        } elseif ($tab === 'anime_season') {
            $season = strtoupper((string) ($params['season'] ?? ['WINTER', 'SPRING', 'SUMMER', 'FALL'][intdiv(now()->month - 1, 3)]));
            $json = $this->query('query ($page: Int, $season: MediaSeason, $year: Int) { Page(page: $page, perPage: 30) { media(type: ANIME, season: $season, seasonYear: $year, sort: POPULARITY_DESC) { '.self::CARD_FIELDS.' } } }', [
                'page' => $page,
                'season' => $season,
                'year' => (int) ($params['year'] ?? now()->year),
            ]);
        } else {
            return [];
        }

        return array_map(fn (array $row): TitleData => $this->card($row), $json['data']['Page']['media'] ?? []);
    }

    public function fetchTitle(string $externalType, string $externalId): TitleData
    {
        $json = $this->query('query ($id: Int) { Media(id: $id, type: ANIME) { '.self::CARD_FIELDS.' duration genres endDate { year month day }
            airingSchedule(perPage: 200) { nodes { episode airingAt } }
            characters(perPage: 15, sort: ROLE) { edges { role node { name { full native } } voiceActors(language: JAPANESE) { id name { full native } image { large } } } }
            staff(perPage: 10) { edges { role node { id name { full native } image { large } } } } } }', ['id' => (int) $externalId], 0);
        $media = $json['data']['Media'] ?? [];
        $card = $this->card($media);

        $units = [];
        foreach ($media['airingSchedule']['nodes'] ?? [] as $node) {
            $units[] = new UnitData(
                sort: (int) $node['episode'],
                unitNo: (int) $node['episode'],
                releaseAt: date(DATE_ATOM, (int) $node['airingAt']),
                lengthValue: isset($media['duration']) ? (int) $media['duration'] * 60 : null,
                lengthUnit: isset($media['duration']) ? 'second' : null,
            );
        }
        usort($units, fn (UnitData $a, UnitData $b): int => $a->sort <=> $b->sort);

        $credits = [];
        foreach ($media['characters']['edges'] ?? [] as $edge) {
            foreach ($edge['voiceActors'] ?? [] as $actor) {
                $credits[] = new CreditData($this->person($actor, 'voice_actor'), 'CV', $edge['node']['name']['full'] ?? null, count($credits));
            }
        }
        foreach ($media['staff']['edges'] ?? [] as $edge) {
            if (in_array($edge['role'] ?? '', ['Director', 'Original Creator', 'Series Composition'], true)) {
                $credits[] = new CreditData($this->person($edge['node'], null), (string) $edge['role'], null, 1000 + count($credits));
            }
        }

        $end = $media['endDate'] ?? [];

        return new TitleData(
            ref: $card->ref,
            name: $card->name,
            type: $card->type,
            originalName: $card->originalName,
            names: array_values(array_map(fn (string $name): array => ['name' => $name, 'locale' => null], array_filter([$media['title']['romaji'] ?? null, $media['title']['english'] ?? null]))),
            releaseStatus: $card->releaseStatus,
            country: $card->country,
            language: $card->country === 'JP' ? 'ja' : null,
            year: $card->year,
            firstReleaseDate: $card->firstReleaseDate,
            endDate: !empty($end['year']) && !empty($end['month']) && !empty($end['day']) ? sprintf('%04d-%02d-%02d', $end['year'], $end['month'], $end['day']) : null,
            totalSeasons: 1,
            totalUnits: isset($media['episodes']) ? (int) $media['episodes'] : null,
            lengthValue: isset($media['duration']) ? (int) $media['duration'] * 60 : null,
            lengthUnit: isset($media['duration']) ? 'second' : null,
            summary: $card->summary,
            popularity: $card->popularity,
            rating: $card->rating,
            genres: array_map(fn (string $genre): array => ['value' => $genre, 'label' => $genre], $media['genres'] ?? []),
            seasons: [new SeasonData(
                seasonNo: 1,
                unitCount: isset($media['episodes']) ? (int) $media['episodes'] : null,
                releaseStatus: $card->releaseStatus === 'completed' ? 'completed' : null,
                firstReleaseDate: $card->firstReleaseDate,
                units: $units,
            )],
            credits: $credits,
            images: $card->images,
            crossIds: $card->crossIds,
            detailLoaded: true,
        );
    }

    private function card(array $row): TitleData
    {
        $start = $row['startDate'] ?? [];
        $date = !empty($start['year']) && !empty($start['month']) && !empty($start['day'])
            ? sprintf('%04d-%02d-%02d', $start['year'], $start['month'], $start['day']) : null;
        $native = $row['title']['native'] ?? null;

        return new TitleData(
            ref: new ExternalRef(self::NAME, 'anime', (string) $row['id'], 'https://anilist.co/anime/'.$row['id']),
            name: (string) ($row['title']['english'] ?? $row['title']['romaji'] ?? $native ?? ''),
            type: ($row['format'] ?? '') === 'MOVIE' ? 'movie' : 'anime',
            originalName: $native,
            releaseStatus: match ($row['status'] ?? '') {
                'FINISHED' => 'completed',
                'RELEASING' => 'ongoing',
                'CANCELLED' => 'cancelled',
                'HIATUS' => 'hiatus',
                default => 'upcoming',
            },
            country: $row['countryOfOrigin'] ?? null,
            year: isset($start['year']) ? (int) $start['year'] : null,
            firstReleaseDate: $date,
            totalUnits: isset($row['episodes']) ? (int) $row['episodes'] : null,
            summary: isset($row['description']) ? $this->htmlSanitizer->toPlainText((string) $row['description']) : null,
            popularity: isset($row['popularity']) ? (float) $row['popularity'] : null,
            // averageScore is 0-100.
            rating: !empty($row['averageScore']) ? round((int) $row['averageScore'] / 10, 1) : null,
            images: array_values(array_filter([
                !empty($row['coverImage']['extraLarge'] ?? $row['coverImage']['large'] ?? null) ? new ImageData('poster', (string) ($row['coverImage']['extraLarge'] ?? $row['coverImage']['large'])) : null,
                !empty($row['bannerImage']) ? new ImageData('banner', (string) $row['bannerImage']) : null,
            ])),
            crossIds: !empty($row['idMal']) ? [new ExternalRef('mal', 'anime', (string) $row['idMal'], 'https://myanimelist.net/anime/'.$row['idMal'])] : [],
        );
    }

    private function person(array $row, ?string $role): PersonData
    {
        return new PersonData(
            ref: new ExternalRef(self::NAME, 'person', (string) $row['id'], 'https://anilist.co/staff/'.$row['id']),
            name: (string) ($row['name']['native'] ?? $row['name']['full'] ?? ''),
            originalName: $row['name']['full'] ?? null,
            knownForRole: $role,
            image: !empty($row['image']['large']) ? new ImageData('avatar', (string) $row['image']['large']) : null,
        );
    }

    private function query(string $query, array $variables, ?int $cacheMinutes = null): array
    {
        return $this->http->postJson(self::NAME, self::API, ['query' => $query, 'variables' => $variables], [], $cacheMinutes ?? (int) $this->settings->getSettingValueByKey('shelf_discover_cache_minutes', 60));
    }
}
