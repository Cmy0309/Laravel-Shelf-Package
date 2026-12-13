<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Shelf\DTO\ExternalRef;
use PluginPlatform\Shelf\DTO\TitleData;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;

/**
 * Internal: turns results of several providers into ONE card per title.
 *
 * Two results are the same title when they share a provider reference (their own id or a cross id such as IMDb), or
 * when their normalised name and year match and both are movies or both are not. A card already in the library
 * carries its local title id and the user's record, so the page can show "in library / watched".
 */
final class ShelfDiscoverAggregator
{
    public function __construct(
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfTitleCardBuilder $cardBuilder,
    ) {}

    /**
     * @param  list<list<TitleData>>  $resultLists  one list per provider, in priority order
     * @return list<array<string, mixed>>
     */
    public function merge(array $resultLists, ?int $userId): array
    {
        /** @var list<list<TitleData>> $groups */
        $groups = [];
        $byKey = [];
        foreach ($resultLists as $results) {
            foreach ($results as $item) {
                $group = $this->findGroup($item, $byKey);
                if ($group === null) {
                    $group = count($groups);
                    $groups[] = [];
                }
                $groups[$group][] = $item;
                foreach ($this->keys($item) as $key) {
                    $byKey[$key] = $group;
                }
            }
        }

        $cards = array_map(fn (array $items): array => $this->card($items), $groups);

        return $this->attachLibrary($cards, $userId);
    }

    /** @param list<TitleData> $items */
    private function card(array $items): array
    {
        $first = $items[0];
        $refs = [];
        $crossIds = [];
        foreach ($items as $item) {
            $refs[$item->ref->key()] = $item->ref->toArray();
            foreach ($item->crossIds as $crossId) {
                $crossIds[$crossId->key()] = $crossId->toArray();
            }
        }

        return [
            'key' => $first->ref->key(),
            'name' => $first->name,
            'original_name' => $this->firstFilled($items, fn (TitleData $item) => $item->originalName),
            'type' => $this->firstFilled($items, fn (TitleData $item) => $item->type),
            'year' => $this->firstFilled($items, fn (TitleData $item) => $item->year),
            // The provider's ISO code in the reference_country form (lower case), so the card shows its dictionary label.
            'country' => $this->firstFilled($items, fn (TitleData $item) => $item->country === null ? null : strtolower($item->country)),
            'release_status' => $this->firstFilled($items, fn (TitleData $item) => $item->releaseStatus),
            'summary' => $this->firstFilled($items, fn (TitleData $item) => $item->summary),
            'popularity' => max(array_map(fn (TitleData $item): float => (float) $item->popularity, $items)),
            'poster_url' => $this->imageUrl($items, 'poster'),
            'backdrop_url' => $this->imageUrl($items, 'backdrop') ?? $this->imageUrl($items, 'banner'),
            'refs' => array_values($refs),
            'cross_ids' => array_values($crossIds),
            'providers' => array_values(array_unique(array_map(fn (TitleData $item): string => $item->ref->provider, $items))),
            'title_id' => null,
            'in_library' => false,
            'my' => null,
        ];
    }

    /** @param list<array<string, mixed>> $cards */
    private function attachLibrary(array $cards, ?int $userId): array
    {
        $refs = [];
        foreach ($cards as $card) {
            foreach ([...$card['refs'], ...$card['cross_ids']] as $ref) {
                $refs[] = $ref;
            }
        }
        $local = $this->externalIdRepository->findTargetIds('title', $refs);
        if ($local === []) {
            return $cards;
        }

        $titleIds = [];
        foreach ($cards as $index => $card) {
            foreach ([...$card['refs'], ...$card['cross_ids']] as $ref) {
                $titleId = $local[ExternalRef::fromArray($ref)->key()] ?? null;
                if ($titleId !== null) {
                    $cards[$index]['title_id'] = $titleId;
                    $cards[$index]['in_library'] = true;
                    $titleIds[] = $titleId;
                    break;
                }
            }
        }

        $titles = $this->titleRepository->findByIds(array_values(array_unique($titleIds)));
        $localCards = collect($this->cardBuilder->build($titles->all(), $userId))->keyBy('id');
        foreach ($cards as $index => $card) {
            if ($card['title_id'] !== null && $localCards->has($card['title_id'])) {
                $localCard = $localCards->get($card['title_id']);
                $cards[$index]['my'] = $localCard['my'];
                $cards[$index]['poster_url'] = $localCard['poster_url'] ?? $card['poster_url'];
                $cards[$index]['name'] = $localCard['name'];
            }
        }

        return $cards;
    }

    /** @param array<string, int> $byKey */
    private function findGroup(TitleData $item, array $byKey): ?int
    {
        foreach ($this->keys($item) as $key) {
            if (isset($byKey[$key])) {
                return $byKey[$key];
            }
        }

        return null;
    }

    /** @return list<string> */
    private function keys(TitleData $item): array
    {
        $keys = [$item->ref->key()];
        foreach ($item->crossIds as $crossId) {
            $keys[] = $crossId->key();
        }
        $movie = $item->type === 'movie' ? 'movie' : 'series';
        foreach (array_filter([$item->name, $item->originalName]) as $name) {
            if ($item->year !== null) {
                $keys[] = 'name|'.$movie.'|'.$item->year.'|'.self::normalize($name);
            }
        }

        return $keys;
    }

    public static function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));

        return (string) preg_replace('/[\s\p{P}\p{S}]+/u', '', $name);
    }

    /** @param list<TitleData> $items */
    private function imageUrl(array $items, string $kind): ?string
    {
        foreach ($items as $item) {
            $image = $item->image($kind);
            if ($image === null) {
                continue;
            }
            if (str_starts_with($image->path, 'http')) {
                return $image->path;
            }
            if ($this->providerRegistry->has($item->ref->provider)) {
                return $this->providerRegistry->get($item->ref->provider)->imageUrl($image->path, $kind);
            }
        }

        return null;
    }

    /**
     * @param  list<TitleData>  $items
     * @param  callable(TitleData): mixed  $value
     */
    private function firstFilled(array $items, callable $value): mixed
    {
        foreach ($items as $item) {
            $result = $value($item);
            if ($result !== null && $result !== '') {
                return $result;
            }
        }

        return null;
    }
}
