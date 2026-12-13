<?php

namespace PluginPlatform\Shelf\Services;

use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Contracts\ShelfDiscoverSourceContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleSearchSourceContract;
use PluginPlatform\Shelf\Interfaces\ShelfDiscoverServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Services\Internal\ShelfDiscoverAggregator;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleMerger;
use Throwable;

/**
 * The discover page. Each provider that can fill a tab is asked (in priority order) and the results are merged by
 * ShelfDiscoverAggregator into one card per title, marked when the title is already in the library. A provider
 * that fails is reported in 'errors' and the page still shows the others.
 */
class ShelfDiscoverService extends BaseService implements ShelfDiscoverServiceInterface
{
    public function __construct(
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfDiscoverAggregator $aggregator,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfTitleCardBuilder $cardBuilder,
        private readonly ShelfTitleMerger $merger,
        private readonly SettingContract $settingService,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    /**
     * @standard-exception list.filterSort: the cards come live from the catalogue providers by tab and page (infinite scroll), not from a table with a filter / sort drawer
     */
    public function getShelfDiscoverList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $tab = (string) $data['tab'];
        $page = (int) ($data['page'] ?? 1);
        $userId = $this->userId();

        if ($tab === 'library') {
            $paginator = $this->titleRepository->searchLibraryTitles($page, 30);

            return [
                'items' => array_map(fn (array $card): array => [...$card, 'title_id' => $card['id'], 'in_library' => true, 'refs' => [], 'providers' => []], $this->cardBuilder->build($paginator->getCollection()->all(), $userId)),
                'page' => $page,
                'has_more' => $paginator->hasMorePages(),
                'infinite_scroll' => filter_var($this->settingService->getSettingValueByKey('shelf_infinite_scroll', true), FILTER_VALIDATE_BOOL),
                'errors' => [],
            ];
        }

        $params = array_filter([
            'year' => $data['year'] ?? null,
            'season' => $data['season'] ?? null,
            'country' => $data['country'] ?? null,
            'type' => $data['type'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $order = $tab === 'anime_season'
            ? $this->merger->providerOrder('anime', 'JP')
            : $this->merger->providerOrder($params['type'] ?? null, $params['country'] ?? null);

        $lists = [];
        $errors = [];
        foreach ($this->providerRegistry->withCapability(ShelfDiscoverSourceContract::class, $order) as $name => $provider) {
            if (!in_array($tab, $provider->discoverTabs(), true)) {
                continue;
            }
            try {
                $lists[] = $provider->discover($tab, $params, $page);
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = $name;
            }
        }

        $items = $this->aggregator->merge($lists, $userId);
        if (isset($params['type'])) {
            $items = array_values(array_filter($items, fn (array $item): bool => $item['type'] === null || $item['type'] === $params['type']));
        }

        return [
            'items' => $items,
            'page' => $page,
            'has_more' => array_filter($lists) !== [],
            // Setting shelf_infinite_scroll: the next page loads on scroll instead of a Load More button.
            'infinite_scroll' => filter_var($this->settingService->getSettingValueByKey('shelf_infinite_scroll', true), FILTER_VALIDATE_BOOL),
            'errors' => $errors,
        ];
    }

    public function searchShelfProviders(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $keyword = trim((string) $data['keyword']);
        $page = (int) ($data['page'] ?? 1);
        $userId = $this->userId();

        $lists = [];
        $errors = [];
        foreach ($this->providerRegistry->withCapability(ShelfTitleSearchSourceContract::class, $this->merger->providerOrder(null, null)) as $name => $provider) {
            try {
                $lists[] = $provider->searchTitles($keyword, $page);
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = $name;
            }
        }

        $local = $page === 1 ? $this->titleRepository->searchLibraryTitles(1, 12, $keyword)->getCollection()->all() : [];

        return [
            'local' => $this->cardBuilder->build($local, $userId),
            'items' => $this->aggregator->merge($lists, $userId),
            'page' => $page,
            'errors' => $errors,
        ];
    }

    /**
     * @standard-exception list.filterSort: the registered catalogue providers, a short fixed list read from code; no filter / sort drawer
     * @standard-exception list.service: the providers are classes, not database rows, so there is no repository list, paging or row abilities
     */
    public function getShelfProviderList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return [
            'providers' => $this->providerRegistry->describe(),
            // The default of the discover country filter: a reference_country value (lower case).
            'default_region' => strtolower((string) $this->settingService->getSettingValueByKey('shelf_default_region', 'MY')),
        ];
    }

    private function userId(): ?int
    {
        return auth()->id() === null ? null : (int) auth()->id();
    }
}
