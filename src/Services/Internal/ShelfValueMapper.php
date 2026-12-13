<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use Throwable;

/**
 * Internal: provider values (TMDB genre 10759, Bangumi tag 校园, country 'KR', role 'Director') to local dictionary
 * values through shelf_value_maps. Country and language map to the ReferenceData dictionaries reference_country /
 * reference_language, whose values are lower case: a provider's 'KR' becomes 'kr'. A value seen for the first time is mapped automatically when a known suggestion or
 * an identical dictionary value exists; otherwise it waits as 'pending' on the Value Maps page and is skipped.
 */
final class ShelfValueMapper
{
    public const DICTIONARIES = [
        'genre' => 'shelf_genre',
        'country' => 'reference_country',
        'language' => 'reference_language',
        'credit_role' => 'shelf_credit_role',
        'platform' => 'shelf_platform',
        'type' => 'shelf_title_type',
    ];

    /** Known provider values. Keys are "provider|kind" (or "*|kind" for every provider). */
    private const SUGGESTIONS = [
        'tmdb|genre' => [
            '28' => 'action', '12' => 'adventure', '16' => 'animation', '35' => 'comedy', '80' => 'crime', '99' => 'documentary',
            '18' => 'drama', '10751' => 'family', '14' => 'fantasy', '36' => 'history', '27' => 'horror', '10402' => 'music',
            '9648' => 'mystery', '10749' => 'romance', '878' => 'sci_fi', '53' => 'thriller', '10752' => 'war', '37' => 'western',
            '10759' => 'action', '10762' => 'kids', '10764' => 'reality', '10765' => 'sci_fi', '10766' => 'drama', '10767' => 'talk',
            '10768' => 'war', '10763' => 'documentary', '10770' => 'drama',
        ],
        '*|genre' => [
            'Action' => 'action', 'Adventure' => 'adventure', 'Comedy' => 'comedy', 'Drama' => 'drama', 'Fantasy' => 'fantasy',
            'Horror' => 'horror', 'Mahou Shoujo' => 'fantasy', 'Mecha' => 'sci_fi', 'Music' => 'music', 'Mystery' => 'mystery',
            'Psychological' => 'thriller', 'Romance' => 'romance', 'Sci-Fi' => 'sci_fi', 'Science-Fiction' => 'sci_fi',
            'Slice of Life' => 'slice_of_life', 'Sports' => 'sports', 'Supernatural' => 'fantasy', 'Thriller' => 'thriller',
            'Crime' => 'crime', 'Family' => 'family', 'History' => 'history', 'War' => 'war', 'Western' => 'western',
            'Children' => 'kids', 'Legal' => 'drama', 'Medical' => 'drama', 'Espionage' => 'thriller', 'Anime' => 'animation',
            '恋爱' => 'romance', '喜剧' => 'comedy', '搞笑' => 'comedy', '校园' => 'school', '日常' => 'slice_of_life', '奇幻' => 'fantasy',
            '科幻' => 'sci_fi', '悬疑' => 'suspense', '推理' => 'mystery', '战斗' => 'action', '热血' => 'action', '冒险' => 'adventure',
            '音乐' => 'music', '运动' => 'sports', '历史' => 'history', '战争' => 'war', '恐怖' => 'horror', '治愈' => 'slice_of_life',
            '古装' => 'costume', '武侠' => 'wuxia', '仙侠' => 'xianxia', '都市' => 'urban', '剧情' => 'drama', '动作' => 'action',
        ],
        '*|credit_role' => [
            'cast' => 'actor', 'CV' => 'voice_actor', 'Director' => 'director', '导演' => 'director', 'Screenplay' => 'writer',
            'Writer' => 'writer', 'Novel' => 'writer', 'Creator' => 'writer', '原作' => 'writer', '脚本' => 'writer',
            '系列构成' => 'writer', 'Original Creator' => 'writer', 'Series Composition' => 'writer', 'Host' => 'host', 'Guest' => 'guest',
        ],
        '*|language' => ['cn' => 'yue', 'zh' => 'zh', 'yue' => 'yue'],
    ];

    /** @var array<string, ?string> */
    private array $memo = [];

    public function __construct(
        private readonly ShelfValueMapRepositoryInterface $valueMapRepository,
        private readonly DictionaryContract $dictionaryService,
    ) {}

    public function map(string $provider, string $kind, ?string $externalValue, ?string $label = null): ?string
    {
        if ($externalValue === null || trim($externalValue) === '') {
            return null;
        }
        $externalValue = trim($externalValue);
        $memoKey = $provider.'|'.$kind.'|'.$externalValue;
        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $map = $this->valueMapRepository->findMap($provider, $kind, $externalValue);
        if ($map === null) {
            $suggested = $this->suggest($provider, $kind, $externalValue);
            $map = $this->valueMapRepository->create([
                'provider' => $provider,
                'kind' => $kind,
                'external_value' => $externalValue,
                'external_label' => $label,
                'dictionary_value' => $suggested,
                'status' => $suggested === null ? ShelfValueMapStatus::PENDING->value : ShelfValueMapStatus::MAPPED->value,
                'hit_count' => 1,
                'last_seen_at' => now(),
            ]);
        } else {
            $this->valueMapRepository->update($map, ['hit_count' => (int) $map->hit_count + 1, 'last_seen_at' => now(), 'external_label' => $map->external_label ?? $label]);
        }

        return $this->memo[$memoKey] = in_array($map->status, [ShelfValueMapStatus::MAPPED, ShelfValueMapStatus::MAPPED->value], true) ? $map->dictionary_value : null;
    }

    /** @param list<array{value: string, label: ?string}> $values */
    public function mapMany(string $provider, string $kind, array $values): array
    {
        $result = [];
        foreach ($values as $value) {
            $mapped = $this->map($provider, $kind, (string) $value['value'], $value['label'] ?? null);
            if ($mapped !== null) {
                $result[] = $mapped;
            }
        }

        return array_values(array_unique($result));
    }

    public function isDictionaryValue(string $kind, string $value): bool
    {
        $dictionary = self::DICTIONARIES[$kind] ?? null;
        if ($dictionary === null) {
            return false;
        }

        try {
            foreach ($this->dictionaryService->getDictionaryItems($dictionary) as $item) {
                if ((string) ($item['value'] ?? '') === $value) {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    private function suggest(string $provider, string $kind, string $value): ?string
    {
        $suggested = self::SUGGESTIONS[$provider.'|'.$kind][$value] ?? self::SUGGESTIONS['*|'.$kind][$value] ?? null;
        if ($suggested !== null) {
            return $this->isDictionaryValue($kind, $suggested) ? $suggested : null;
        }

        // ISO codes and identical values need no mapping (country 'KR' → 'kr', language 'ko', genre 'drama').
        foreach (array_unique([$value, strtolower($value), strtoupper($value), str_replace([' ', '-'], '_', strtolower($value))]) as $candidate) {
            if ($this->isDictionaryValue($kind, $candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
