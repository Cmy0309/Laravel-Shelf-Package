<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfValueMap;
use PluginPlatform\Shelf\Services\Internal\ShelfValueMapper;

class ShelfValueMapperTest extends BaseTestCase
{
    /** @var list<array<string, mixed>> */
    private array $created = [];

    #[Test]
    public function a_known_provider_value_is_mapped_when_the_dictionary_has_it(): void
    {
        $mapper = $this->mapper(['shelf_genre' => ['action', 'drama']]);

        $this->assertSame('action', $mapper->map('tmdb', 'genre', '10759', 'Action & Adventure'));
        $this->assertSame('mapped', $this->created[0]['status']);
        $this->assertSame('action', $this->created[0]['dictionary_value']);
    }

    #[Test]
    public function an_identical_dictionary_value_needs_no_suggestion(): void
    {
        $mapper = $this->mapper(['reference_country' => ['kr', 'jp'], 'reference_language' => ['ko', 'yue']]);

        // The providers send upper-case ISO country codes; reference_country keeps them lower case.
        $this->assertSame('kr', $mapper->map('tmdb', 'country', 'KR'));
        $this->assertSame('kr', $this->created[0]['dictionary_value']);
        $this->assertSame('jp', $mapper->map('tvmaze', 'country', 'jp'));
        $this->assertSame('ko', $mapper->map('tmdb', 'language', 'ko'));
        $this->assertSame('yue', $mapper->map('tmdb', 'language', 'cn'));
        $this->assertNull($mapper->map('tmdb', 'country', 'XX'));
    }

    #[Test]
    public function an_unknown_value_waits_as_pending_and_is_skipped(): void
    {
        $mapper = $this->mapper(['shelf_genre' => ['action']]);

        $this->assertNull($mapper->map('bangumi', 'genre', '百合'));
        $this->assertSame('pending', $this->created[0]['status']);
        $this->assertNull($this->created[0]['dictionary_value']);
    }

    #[Test]
    public function a_suggestion_missing_from_the_dictionary_is_not_mapped(): void
    {
        $mapper = $this->mapper(['shelf_genre' => ['drama']]);

        $this->assertNull($mapper->map('tmdb', 'genre', '28'));
        $this->assertSame('pending', $this->created[0]['status']);
    }

    #[Test]
    public function map_many_drops_unmapped_values_and_duplicates(): void
    {
        $mapper = $this->mapper(['shelf_genre' => ['action', 'comedy']]);

        $result = $mapper->mapMany('tmdb', 'genre', [
            ['value' => '28', 'label' => 'Action'],
            ['value' => '10759', 'label' => 'Action & Adventure'],
            ['value' => '35', 'label' => 'Comedy'],
            ['value' => '99999', 'label' => 'Unknown'],
        ]);

        $this->assertSame(['action', 'comedy'], $result);
    }

    #[Test]
    public function empty_values_are_ignored_without_a_value_map(): void
    {
        $mapper = $this->mapper([]);

        $this->assertNull($mapper->map('tmdb', 'genre', '  '));
        $this->assertNull($mapper->map('tmdb', 'genre', null));
        $this->assertSame([], $this->created);
    }

    /** @param array<string, list<string>> $dictionaries */
    private function mapper(array $dictionaries): ShelfValueMapper
    {
        $this->created = [];
        $repository = $this->createStub(ShelfValueMapRepositoryInterface::class);
        $repository->method('findMap')->willReturn(null);
        $repository->method('create')->willReturnCallback(function (array $data): ShelfValueMap {
            $this->created[] = $data;

            return (new ShelfValueMap)->forceFill($data);
        });

        $dictionary = $this->createStub(DictionaryContract::class);
        $dictionary->method('getDictionaryItems')->willReturnCallback(
            fn (string $key): array => array_map(fn (string $value): array => ['value' => $value, 'label' => $value], $dictionaries[$key] ?? []),
        );

        return new ShelfValueMapper($repository, $dictionary);
    }
}
