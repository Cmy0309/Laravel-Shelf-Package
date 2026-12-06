<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Catalog\Data\ExternalRef;
use PluginPlatform\Shelf\Catalog\Data\TitleData;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Services\Internal\ShelfDiscoverAggregator;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;

class ShelfDiscoverAggregatorTest extends BaseTestCase
{
    #[Test]
    public function results_sharing_a_cross_id_become_one_card(): void
    {
        $imdb = new ExternalRef('imdb', 'title', 'tt0903747');
        $tmdb = $this->item('tmdb', '1396', 'Breaking Bad', 'tv', 2008, crossIds: [$imdb], popularity: 80.0);
        $tvmaze = $this->item('tvmaze', '169', 'Breaking Bad (US)', 'tv', 2008, crossIds: [$imdb], summary: 'A teacher turns to crime.');

        $cards = $this->aggregator()->merge([[$tmdb], [$tvmaze]], null);

        $this->assertCount(1, $cards);
        $this->assertSame('tmdb|tv|1396', $cards[0]['key']);
        $this->assertSame('Breaking Bad', $cards[0]['name'], 'the first provider in priority order names the card');
        $this->assertSame('A teacher turns to crime.', $cards[0]['summary'], 'empty fields are filled from the next provider');
        $this->assertSame(['tmdb', 'tvmaze'], $cards[0]['providers']);
        $this->assertCount(2, $cards[0]['refs']);
        $this->assertFalse($cards[0]['in_library']);
    }

    #[Test]
    public function results_with_the_same_normalised_name_and_year_become_one_card(): void
    {
        $anilist = $this->item('anilist', '21', 'Frieren: Beyond Journey’s End', 'anime', 2023);
        $bangumi = $this->item('bangumi', '400602', '葬送的芙莉莲', 'anime', 2023, originalName: 'frieren beyond journeys end');

        $cards = $this->aggregator()->merge([[$anilist], [$bangumi]], null);

        $this->assertCount(1, $cards);
        $this->assertSame(['anilist', 'bangumi'], $cards[0]['providers']);
    }

    #[Test]
    public function a_movie_and_a_series_with_the_same_name_and_year_stay_apart(): void
    {
        $movie = $this->item('tmdb', '1', 'Dune', 'movie', 2021);
        $series = $this->item('tvmaze', '2', 'Dune', 'tv', 2021);
        $otherYear = $this->item('tvmaze', '3', 'Dune', 'movie', 1984);

        $cards = $this->aggregator()->merge([[$movie], [$series, $otherYear]], null);

        $this->assertCount(3, $cards);
    }

    #[Test]
    public function normalising_ignores_case_spaces_and_punctuation(): void
    {
        $this->assertSame('frierenbeyondjourneysend', ShelfDiscoverAggregator::normalize('  Frieren: Beyond Journey’s End '));
        $this->assertSame('葬送的芙莉莲', ShelfDiscoverAggregator::normalize('葬送的 芙莉莲！'));
    }

    /** @param list<ExternalRef> $crossIds */
    private function item(string $provider, string $id, string $name, string $type, ?int $year, array $crossIds = [], ?float $popularity = null, ?string $summary = null, ?string $originalName = null): TitleData
    {
        $externalType = $type === 'movie' ? 'movie' : ($provider === 'tmdb' ? 'tv' : 'title');

        return new TitleData(
            ref: new ExternalRef($provider, $externalType, $id),
            name: $name,
            type: $type,
            originalName: $originalName,
            year: $year,
            summary: $summary,
            popularity: $popularity,
            crossIds: $crossIds,
        );
    }

    private function aggregator(): ShelfDiscoverAggregator
    {
        $externalIds = $this->createStub(ShelfExternalIdRepositoryInterface::class);
        $externalIds->method('findTargetIds')->willReturn([]);
        $seasons = $this->createStub(ShelfSeasonRepositoryInterface::class);
        $records = $this->createStub(ShelfRecordRepositoryInterface::class);
        $cardBuilder = new ShelfTitleCardBuilder(
            $this->createStub(ShelfImageServiceInterface::class),
            $seasons,
            $records,
            new ShelfProgressCalculator($seasons, $records),
        );

        return new ShelfDiscoverAggregator(new ShelfProviderRegistry([]), $externalIds, $this->createStub(ShelfTitleRepositoryInterface::class), $cardBuilder);
    }
}
