<?php

namespace PluginPlatform\Shelf\Services;

use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Catalog\Contracts\ProvidesDiscover;
use PluginPlatform\Shelf\Catalog\Contracts\SearchesTitles;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Interfaces\ShelfDiscoverServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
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

    public function getShelfDiscoverList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $tab = (string) $data['tab'];
        $page = (int) ($data['page'] ?? 1);
        $userId = $this->userId();

        if ($tab === 'library') {
            $filters = [];
            $paginator = $this->titleRepository->getTitleList($page, 30, $filters, [], null);

            return [
                'items' => array_map(fn (array $card): array => [...$card, 'title_id' => $card['id'], 'in_library' => true, 'refs' => [], 'providers' => []], $this->cardBuilder->build($paginator->getCollection()->all(), $userId)),
                'page' => $page,
                'has_more' => $paginator->hasMorePages(),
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
        foreach ($this->providerRegistry->withCapability(ProvidesDiscover::class, $order) as $name => $provider) {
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
        foreach ($this->providerRegistry->withCapability(SearchesTitles::class, $this->merger->providerOrder(null, null)) as $name => $provider) {
            try {
                $lists[] = $provider->searchTitles($keyword, $page);
            } catch (Throwable $exception) {
                report($exception);
                $errors[] = $name;
            }
        }

        $local = $page === 1 ? $this->titleRepository->getTitleList(1, 12, [], [], $keyword)->getCollection()->all() : [];

        return [
            'local' => $this->cardBuilder->build($local, $userId),
            'items' => $this->aggregator->merge($lists, $userId),
            'page' => $page,
            'errors' => $errors,
        ];
    }

    public function getShelfProviderList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return [
            'providers' => $this->providerRegistry->describe(),
            'default_region' => $this->settingService->getSettingValueByKey('shelf_default_region', 'MY'),
        ];
    }

    private function userId(): ?int
    {
        return auth()->id() === null ? null : (int) auth()->id();
    }
}
