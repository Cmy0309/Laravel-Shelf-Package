<?php

namespace PluginPlatform\Shelf\Mechanisms\Catalog\Sources;

use PluginPlatform\Core\Mechanisms\Html\Services\HtmlSanitizer;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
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

/**
 * TVmaze (https://www.tvmaze.com): exact air times of western series. Data licensed CC BY-SA 4.0; the attribution
 * must be shown wherever its data is shown. No key needed.
 */
class TvmazeSource implements ShelfProviderContract, ShelfTitleDetailSourceContract, ShelfTitleSearchSourceContract
{
    public const NAME = 'tvmaze';

    private const API = 'https://api.tvmaze.com';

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
        return 'TVmaze';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function attribution(): array
    {
        return [
            'name' => 'TVmaze',
            'notice' => 'Schedule data from TVmaze.com, licensed CC BY-SA 4.0.',
            'url' => 'https://www.tvmaze.com',
            'logo_url' => null,
            'licence' => 'CC BY-SA 4.0',
        ];
    }

    public function imageUrl(string $path, string $kind): string
    {
        return $path;
    }

    public function probe(): void
    {
        $this->http->getJson(self::NAME, self::API.'/shows/1');
    }

    public function externalUrl(ExternalRef $ref): ?string
    {
        return 'https://www.tvmaze.com/shows/'.$ref->externalId;
    }

    public function searchTitles(string $query, int $page = 1): array
    {
        if ($page > 1) {
            return [];
        }

        $json = $this->http->getJson(self::NAME, self::API.'/search/shows', ['q' => $query], [], (int) $this->settings->getSettingValueByKey('shelf_discover_cache_minutes', 60));

        return array_map(fn (array $row): TitleData => $this->card($row['show'] ?? []), $json);
    }

    public function fetchTitle(string $externalType, string $externalId): TitleData
    {
        $show = $this->http->getJson(self::NAME, self::API.'/shows/'.$externalId, ['embed[]' => 'episodes']);
        $cast = $this->http->getJson(self::NAME, self::API.'/shows/'.$externalId.'/cast');
        $card = $this->card($show);

        $bySeason = [];
        foreach ($show['_embedded']['episodes'] ?? [] as $episode) {
            $bySeason[(int) ($episode['season'] ?? 1)][] = $episode;
        }
        $seasons = [];
        foreach ($bySeason as $no => $episodes) {
            $units = [];
            foreach ($episodes as $index => $episode) {
                $units[] = new UnitData(
                    sort: $index + 1,
                    unitNo: isset($episode['number']) ? (int) $episode['number'] : null,
                    name: $episode['name'] ?? null,
                    variant: ($episode['type'] ?? 'regular') === 'regular' ? ShelfUnitVariant::REGULAR->value : ShelfUnitVariant::SPECIAL->value,
                    releaseAt: $episode['airstamp'] ?? $episode['airdate'] ?? null,
                    lengthValue: isset($episode['runtime']) ? (int) $episode['runtime'] * 60 : null,
                    lengthUnit: isset($episode['runtime']) ? 'second' : null,
                );
            }
            $seasons[] = new SeasonData(seasonNo: $no, unitCount: count($units), firstReleaseDate: $episodes[0]['airdate'] ?? null, units: $units);
        }

        $credits = [];
        $limit = max(0, (int) $this->settings->getSettingValueByKey('shelf_import_credit_limit', 20));
        foreach (array_slice($cast, 0, $limit) as $index => $row) {
            $person = $row['person'] ?? [];
            $credits[] = new CreditData(new PersonData(
                ref: new ExternalRef(self::NAME, 'person', (string) $person['id'], $person['url'] ?? null),
                name: (string) ($person['name'] ?? ''),
                birthDate: $person['birthday'] ?? null,
                knownForRole: 'actor',
                image: !empty($person['image']['medium']) ? new ImageData('avatar', (string) $person['image']['medium']) : null,
            ), 'cast', $row['character']['name'] ?? null, $index);
        }

        return new TitleData(
            ref: $card->ref,
            name: $card->name,
            type: $card->type,
            releaseStatus: $card->releaseStatus,
            country: $card->country,
            language: $card->language,
            year: $card->year,
            firstReleaseDate: $card->firstReleaseDate,
            endDate: $show['ended'] ?? null,
            totalSeasons: count($seasons),
            totalUnits: array_sum(array_map(fn (SeasonData $season): int => (int) $season->unitCount, $seasons)) ?: null,
            lengthValue: $card->lengthValue,
            lengthUnit: $card->lengthUnit,
            summary: $card->summary,
            popularity: $card->popularity,
            rating: $card->rating,
            genres: array_map(fn (string $genre): array => ['value' => $genre, 'label' => $genre], $show['genres'] ?? []),
            seasons: $seasons,
            credits: $credits,
            images: $card->images,
            crossIds: $card->crossIds,
            detailLoaded: true,
        );
    }

    private function card(array $show): TitleData
    {
        $runtime = $show['averageRuntime'] ?? $show['runtime'] ?? null;
        $type = match ($show['type'] ?? '') {
            'Animation' => 'anime',
            'Documentary' => 'documentary',
            'Reality', 'Talk Show', 'Game Show', 'Variety' => 'variety',
            default => 'drama',
        };

        return new TitleData(
            ref: new ExternalRef(self::NAME, 'show', (string) ($show['id'] ?? ''), $show['url'] ?? null),
            name: (string) ($show['name'] ?? ''),
            type: $type,
            releaseStatus: match ($show['status'] ?? '') {
                'Running' => 'ongoing',
                'Ended' => 'completed',
                'To Be Determined' => 'hiatus',
                default => 'upcoming',
            },
            country: $show['network']['country']['code'] ?? $show['webChannel']['country']['code'] ?? null,
            language: $this->language($show['language'] ?? null),
            year: !empty($show['premiered']) ? (int) substr((string) $show['premiered'], 0, 4) : null,
            firstReleaseDate: $show['premiered'] ?? null,
            lengthValue: $runtime !== null ? (int) $runtime * 60 : null,
            lengthUnit: $runtime !== null ? 'second' : null,
            summary: isset($show['summary']) ? $this->htmlSanitizer->toPlainText((string) $show['summary']) : null,
            popularity: isset($show['weight']) ? (float) $show['weight'] : null,
            rating: !empty($show['rating']['average']) ? round((float) $show['rating']['average'], 1) : null,
            images: !empty($show['image']['original']) ? [new ImageData('poster', (string) $show['image']['original'])] : [],
            crossIds: array_values(array_filter([
                !empty($show['externals']['imdb']) ? new ExternalRef('imdb', 'title', (string) $show['externals']['imdb'], 'https://www.imdb.com/title/'.$show['externals']['imdb']) : null,
                !empty($show['externals']['thetvdb']) ? new ExternalRef('tvdb', 'series', (string) $show['externals']['thetvdb']) : null,
            ])),
        );
    }

    private function language(?string $language): ?string
    {
        return match ($language) {
            'English' => 'en',
            'Chinese' => 'zh',
            'Japanese' => 'ja',
            'Korean' => 'ko',
            'Thai' => 'th',
            'French' => 'fr',
            'German' => 'de',
            'Spanish' => 'es',
            default => null,
        };
    }
}
