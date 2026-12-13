<?php

namespace PluginPlatform\Shelf\Mechanisms\Catalog\Sources;

use Illuminate\Support\Carbon;
use PluginPlatform\Core\Mechanisms\Secrets\Contracts\SecretConfigContract;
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
use PluginPlatform\Shelf\Enums\ShelfUnitKind;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;
use Throwable;

/**
 * The Movie Database (https://www.themoviedb.org). Main provider for drama, movie, variety and documentary of every
 * country. Free for non-commercial use with attribution; needs the v4 "API Read Access Token" (secret
 * shelf.tmdb.api_token).
 */
class TmdbSource implements ShelfDiscoverSourceContract, ShelfPersonCreditsSourceContract, ShelfProviderContract, ShelfTitleDetailSourceContract, ShelfTitleSearchSourceContract
{
    public const NAME = 'tmdb';

    private const API = 'https://api.themoviedb.org/3';

    private const IMAGE = 'https://image.tmdb.org/t/p/';

    private const GENRE_ANIMATION = 16;

    private const GENRE_DOCUMENTARY = 99;

    private const VARIETY_GENRES = [10764, 10767];

    private const MAX_SEASONS = 40;

    public function __construct(
        private readonly ProviderHttpClient $http,
        private readonly SecretConfigContract $secrets,
        private readonly SettingContract $settings,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'TMDB';
    }

    public function isConfigured(): bool
    {
        return filled($this->secrets->getSecretValueByKey('shelf.tmdb.api_token', null));
    }

    public function attribution(): array
    {
        return [
            'name' => 'TMDB',
            'notice' => 'This product uses the TMDB API but is not endorsed or certified by TMDB.',
            'url' => 'https://www.themoviedb.org',
            'logo_url' => null,
            'licence' => 'TMDB API Terms of Use (non-commercial)',
        ];
    }

    public function imageUrl(string $path, string $kind): string
    {
        $size = match ($kind) {
            'backdrop', 'banner' => 'w1280',
            'avatar' => 'w185',
            'still' => 'w300',
            default => 'w500',
        };

        return self::IMAGE.$size.$path;
    }

    public function probe(): void
    {
        $this->get('/configuration');
    }

    public function externalUrl(ExternalRef $ref): ?string
    {
        return 'https://www.themoviedb.org/'.$ref->externalType.'/'.$ref->externalId;
    }

    public function searchTitles(string $query, int $page = 1): array
    {
        $json = $this->get('/search/multi', ['query' => $query, 'page' => $page, 'include_adult' => 'false'], $this->cacheMinutes());

        return $this->mapList($json['results'] ?? []);
    }

    public function discoverTabs(): array
    {
        return ['trending', 'year', 'anime_season'];
    }

    public function discover(string $tab, array $params = [], int $page = 1): array
    {
        $cache = $this->cacheMinutes();
        // The country filter is a reference_country value (lower case); TMDB takes the upper-case ISO code.
        $origin = !empty($params['country']) ? ['with_origin_country' => strtoupper((string) $params['country'])] : [];

        return match ($tab) {
            'trending' => $this->mapList($this->get('/trending/all/week', ['page' => $page], $cache)['results'] ?? []),
            // By year, optionally of one origin country.
            'year' => [
                ...$this->mapList($this->get('/discover/tv', ['first_air_date_year' => $params['year'] ?? now()->year, ...$origin, 'sort_by' => 'popularity.desc', 'page' => $page], $cache)['results'] ?? [], 'tv'),
                ...$this->mapList($this->get('/discover/movie', ['primary_release_year' => $params['year'] ?? now()->year, ...$origin, 'sort_by' => 'popularity.desc', 'page' => $page], $cache)['results'] ?? [], 'movie'),
            ],
            'anime_season' => $this->mapList($this->get('/discover/tv', [
                'with_genres' => self::GENRE_ANIMATION,
                'with_origin_country' => 'JP',
                'first_air_date.gte' => $this->seasonStart($params)->format('Y-m-d'),
                'first_air_date.lte' => $this->seasonStart($params)->addMonths(3)->subDay()->format('Y-m-d'),
                'sort_by' => 'popularity.desc',
                'page' => $page,
            ], $cache)['results'] ?? [], 'tv'),
            default => [],
        };
    }

    public function fetchPersonCredits(string $externalId): array
    {
        $json = $this->get('/person/'.$externalId.'/combined_credits', [], $this->cacheMinutes());
        $items = [...($json['cast'] ?? []), ...($json['crew'] ?? [])];
        usort($items, fn (array $a, array $b): int => strcmp((string) ($b['release_date'] ?? $b['first_air_date'] ?? ''), (string) ($a['release_date'] ?? $a['first_air_date'] ?? '')));

        return $this->mapList($items);
    }

    public function fetchTitle(string $externalType, string $externalId): TitleData
    {
        return $externalType === 'movie' ? $this->fetchMovie($externalId) : $this->fetchTv($externalId);
    }

    private function fetchTv(string $id): TitleData
    {
        $json = $this->get('/tv/'.$id, ['append_to_response' => 'external_ids,aggregate_credits,alternative_titles']);
        $type = $this->tvType($json);

        $seasons = [];
        foreach (array_slice($json['seasons'] ?? [], 0, self::MAX_SEASONS) as $season) {
            $no = (int) ($season['season_number'] ?? 0);
            $units = [];
            try {
                $detail = $this->get('/tv/'.$id.'/season/'.$no);
                foreach ($detail['episodes'] ?? [] as $index => $episode) {
                    $units[] = new UnitData(
                        sort: $index + 1,
                        unitNo: isset($episode['episode_number']) ? (int) $episode['episode_number'] : null,
                        name: $episode['name'] ?? null,
                        variant: $no === 0 || ($episode['episode_type'] ?? '') === 'special' ? ShelfUnitVariant::SPECIAL->value : ShelfUnitVariant::REGULAR->value,
                        releaseAt: $episode['air_date'] ?? null,
                        lengthValue: isset($episode['runtime']) ? (int) $episode['runtime'] * 60 : null,
                        lengthUnit: isset($episode['runtime']) ? 'second' : null,
                    );
                }
            } catch (Throwable) {
                // A season without details still keeps its episode count.
            }
            $seasons[] = new SeasonData(
                seasonNo: $no,
                name: $season['name'] ?? null,
                unitKind: $type === 'variety' ? ShelfUnitKind::ISSUE->value : ShelfUnitKind::EPISODE->value,
                unitCount: isset($season['episode_count']) ? (int) $season['episode_count'] : null,
                firstReleaseDate: $season['air_date'] ?? null,
                units: $units,
                ref: new ExternalRef(self::NAME, 'tv_season', $id.'/'.$no),
            );
        }

        $runtime = $json['episode_run_time'][0] ?? ($json['last_episode_to_air']['runtime'] ?? null);

        return new TitleData(
            ref: new ExternalRef(self::NAME, 'tv', $id, 'https://www.themoviedb.org/tv/'.$id),
            name: (string) ($json['name'] ?? $json['original_name'] ?? ''),
            type: $type,
            originalName: $json['original_name'] ?? null,
            names: $this->alternativeNames($json['alternative_titles']['results'] ?? []),
            releaseStatus: $this->tvStatus($json),
            country: $json['origin_country'][0] ?? null,
            language: $json['original_language'] ?? null,
            year: $this->year($json['first_air_date'] ?? null),
            firstReleaseDate: $json['first_air_date'] ?: null,
            endDate: ($json['status'] ?? '') === 'Ended' ? ($json['last_air_date'] ?? null) : null,
            totalSeasons: isset($json['number_of_seasons']) ? (int) $json['number_of_seasons'] : null,
            totalUnits: isset($json['number_of_episodes']) ? (int) $json['number_of_episodes'] : null,
            lengthValue: $runtime !== null ? (int) $runtime * 60 : null,
            lengthUnit: $runtime !== null ? 'second' : null,
            summary: $json['overview'] ?? null,
            popularity: isset($json['popularity']) ? (float) $json['popularity'] : null,
            rating: $this->rating($json),
            ratingCount: $this->ratingCount($json),
            genres: $this->genres($json['genres'] ?? []),
            seasons: $seasons,
            credits: $this->credits($json['aggregate_credits'] ?? [], $type === 'anime', true),
            images: $this->images($json),
            crossIds: $this->crossIds($json['external_ids'] ?? []),
            detailLoaded: true,
        );
    }

    private function fetchMovie(string $id): TitleData
    {
        $json = $this->get('/movie/'.$id, ['append_to_response' => 'external_ids,credits,alternative_titles']);
        $genreIds = array_map(fn (array $genre): int => (int) $genre['id'], $json['genres'] ?? []);
        $runtime = isset($json['runtime']) && $json['runtime'] > 0 ? (int) $json['runtime'] : null;
        $released = ($json['status'] ?? '') === 'Released';

        return new TitleData(
            ref: new ExternalRef(self::NAME, 'movie', $id, 'https://www.themoviedb.org/movie/'.$id),
            name: (string) ($json['title'] ?? $json['original_title'] ?? ''),
            type: in_array(self::GENRE_DOCUMENTARY, $genreIds, true) ? 'documentary' : 'movie',
            originalName: $json['original_title'] ?? null,
            names: $this->alternativeNames($json['alternative_titles']['titles'] ?? []),
            releaseStatus: match ($json['status'] ?? '') {
                'Released' => 'completed',
                'Canceled' => 'cancelled',
                default => 'upcoming',
            },
            country: $json['origin_country'][0] ?? $json['production_countries'][0]['iso_3166_1'] ?? null,
            language: $json['original_language'] ?? null,
            year: $this->year($json['release_date'] ?? null),
            firstReleaseDate: $json['release_date'] ?: null,
            totalSeasons: 1,
            totalUnits: 1,
            lengthValue: $runtime !== null ? $runtime * 60 : null,
            lengthUnit: $runtime !== null ? 'second' : null,
            summary: $json['overview'] ?? null,
            popularity: isset($json['popularity']) ? (float) $json['popularity'] : null,
            rating: $this->rating($json),
            ratingCount: $this->ratingCount($json),
            genres: $this->genres($json['genres'] ?? []),
            seasons: [new SeasonData(
                seasonNo: 1,
                unitCount: 1,
                releaseStatus: $released ? 'completed' : null,
                firstReleaseDate: $json['release_date'] ?: null,
                units: [new UnitData(sort: 1, unitNo: 1, releaseAt: $json['release_date'] ?: null, lengthValue: $runtime !== null ? $runtime * 60 : null, lengthUnit: $runtime !== null ? 'second' : null)],
            )],
            credits: $this->credits($json['credits'] ?? [], false, false),
            images: $this->images($json),
            crossIds: $this->crossIds($json['external_ids'] ?? []),
            detailLoaded: true,
        );
    }

    /** vote_average (0-10); a title nobody voted on has none. */
    private function rating(array $json): ?float
    {
        return !empty($json['vote_count']) && isset($json['vote_average']) ? round((float) $json['vote_average'], 1) : null;
    }

    private function ratingCount(array $json): ?int
    {
        return !empty($json['vote_count']) ? (int) $json['vote_count'] : null;
    }

    /** @return list<TitleData> search, discover or person-credit results (movie and tv only) */
    private function mapList(array $results, ?string $mediaType = null): array
    {
        $items = [];
        $seen = [];
        foreach ($results as $row) {
            $media = $mediaType ?? ($row['media_type'] ?? null);
            if (!in_array($media, ['movie', 'tv'], true) || !isset($row['id']) || isset($seen[$media.$row['id']])) {
                continue;
            }
            $seen[$media.$row['id']] = true;
            $genreIds = array_map('intval', $row['genre_ids'] ?? []);
            $date = $media === 'movie' ? ($row['release_date'] ?? null) : ($row['first_air_date'] ?? null);
            $items[] = new TitleData(
                ref: new ExternalRef(self::NAME, $media, (string) $row['id'], 'https://www.themoviedb.org/'.$media.'/'.$row['id']),
                name: (string) ($row['title'] ?? $row['name'] ?? $row['original_title'] ?? $row['original_name'] ?? ''),
                type: $media === 'movie'
                    ? (in_array(self::GENRE_DOCUMENTARY, $genreIds, true) ? 'documentary' : 'movie')
                    : $this->tvTypeFrom($genreIds, $row['origin_country'] ?? [], $row['original_language'] ?? null),
                originalName: $row['original_title'] ?? $row['original_name'] ?? null,
                country: $row['origin_country'][0] ?? null,
                language: $row['original_language'] ?? null,
                year: $this->year($date),
                firstReleaseDate: $date ?: null,
                summary: $row['overview'] ?? null,
                popularity: isset($row['popularity']) ? (float) $row['popularity'] : null,
                rating: $this->rating($row),
                ratingCount: $this->ratingCount($row),
                images: array_values(array_filter([
                    !empty($row['poster_path']) ? new ImageData('poster', $row['poster_path']) : null,
                    !empty($row['backdrop_path']) ? new ImageData('backdrop', $row['backdrop_path']) : null,
                ])),
            );
        }

        return $items;
    }

    private function tvType(array $json): string
    {
        return $this->tvTypeFrom(
            array_map(fn (array $genre): int => (int) $genre['id'], $json['genres'] ?? []),
            $json['origin_country'] ?? [],
            $json['original_language'] ?? null,
        );
    }

    private function tvTypeFrom(array $genreIds, array $countries, ?string $language): string
    {
        if (in_array(self::GENRE_ANIMATION, $genreIds, true) && (in_array('JP', $countries, true) || $language === 'ja')) {
            return 'anime';
        }
        if (in_array(self::GENRE_DOCUMENTARY, $genreIds, true)) {
            return 'documentary';
        }
        if (array_intersect(self::VARIETY_GENRES, $genreIds) !== []) {
            return 'variety';
        }

        return in_array(self::GENRE_ANIMATION, $genreIds, true) ? 'anime' : 'drama';
    }

    private function tvStatus(array $json): string
    {
        $first = $json['first_air_date'] ?? null;
        if ($first === null || $first === '' || $first > now()->format('Y-m-d')) {
            return 'upcoming';
        }

        return match ($json['status'] ?? '') {
            'Ended' => 'completed',
            'Canceled' => 'cancelled',
            'In Production', 'Planned', 'Pilot' => 'upcoming',
            default => 'ongoing',
        };
    }

    /** @return list<array{value: string, label: ?string}> */
    private function genres(array $genres): array
    {
        return array_values(array_map(fn (array $genre): array => ['value' => (string) $genre['id'], 'label' => $genre['name'] ?? null], $genres));
    }

    /** @return list<array{name: string, locale: ?string}> */
    private function alternativeNames(array $titles): array
    {
        $names = [];
        foreach ($titles as $title) {
            if (filled($title['title'] ?? null)) {
                $names[] = ['name' => (string) $title['title'], 'locale' => isset($title['iso_3166_1']) ? strtolower((string) $title['iso_3166_1']) : null];
            }
        }

        return array_slice($names, 0, 20);
    }

    /** @return list<CreditData> cast in billing order, then directors and writers */
    private function credits(array $credits, bool $voice, bool $aggregate): array
    {
        $limit = max(0, (int) $this->settings->getSettingValueByKey('shelf_import_credit_limit', 20));
        $result = [];
        foreach (array_slice($credits['cast'] ?? [], 0, $limit) as $index => $cast) {
            $character = $aggregate ? ($cast['roles'][0]['character'] ?? null) : ($cast['character'] ?? null);
            $result[] = new CreditData($this->person($cast, $voice ? 'voice_actor' : 'actor'), 'cast', $character ?: null, $index);
        }
        foreach ($credits['crew'] ?? [] as $crew) {
            $job = $aggregate ? ($crew['jobs'][0]['job'] ?? '') : ($crew['job'] ?? '');
            if (in_array($job, ['Director', 'Screenplay', 'Writer', 'Novel', 'Creator'], true)) {
                $result[] = new CreditData($this->person($crew, null), $job, null, 1000 + count($result));
            }
        }

        return $result;
    }

    private function person(array $row, ?string $role): PersonData
    {
        return new PersonData(
            ref: new ExternalRef(self::NAME, 'person', (string) $row['id'], 'https://www.themoviedb.org/person/'.$row['id']),
            name: (string) ($row['name'] ?? $row['original_name'] ?? ''),
            originalName: $row['original_name'] ?? null,
            knownForRole: $role,
            image: !empty($row['profile_path']) ? new ImageData('avatar', $row['profile_path']) : null,
        );
    }

    /** @return list<ImageData> */
    private function images(array $json): array
    {
        return array_values(array_filter([
            !empty($json['poster_path']) ? new ImageData('poster', $json['poster_path']) : null,
            !empty($json['backdrop_path']) ? new ImageData('backdrop', $json['backdrop_path']) : null,
        ]));
    }

    /** @return list<ExternalRef> */
    private function crossIds(array $ids): array
    {
        return array_values(array_filter([
            !empty($ids['imdb_id']) ? new ExternalRef('imdb', 'title', (string) $ids['imdb_id'], 'https://www.imdb.com/title/'.$ids['imdb_id']) : null,
            !empty($ids['tvdb_id']) ? new ExternalRef('tvdb', 'series', (string) $ids['tvdb_id']) : null,
        ]));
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

    private function year(?string $date): ?int
    {
        return $date !== null && strlen($date) >= 4 ? (int) substr($date, 0, 4) : null;
    }

    private function cacheMinutes(): int
    {
        return (int) $this->settings->getSettingValueByKey('shelf_discover_cache_minutes', 60);
    }

    private function get(string $path, array $query = [], int $cacheMinutes = 0): array
    {
        return $this->http->getJson(
            self::NAME,
            self::API.$path,
            [...$query, 'language' => (string) $this->settings->getSettingValueByKey('shelf_provider_language', 'zh-CN')],
            ['Authorization' => 'Bearer '.(string) $this->secrets->getSecretValueByKey('shelf.tmdb.api_token', '')],
            $cacheMinutes,
        );
    }
}
