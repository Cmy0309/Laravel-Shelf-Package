<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Events\Shelf\MergeShelfTitlesEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleMergeRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleSynchronizer;

/**
 * Catalogue maintenance on one title: sync from providers, change the primary provider, merge a duplicate title
 * into another.
 */
class ShelfSyncService extends BaseService implements ShelfSyncServiceInterface
{
    public function __construct(
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfImageRepositoryInterface $imageRepository,
        private readonly ShelfPersonRepositoryInterface $personRepository,
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly ShelfTitleMergeRepositoryInterface $mergeRepository,
        private readonly ShelfTitleSynchronizer $synchronizer,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function syncShelfTitle(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        if ($this->externalIdRepository->getOfTarget('title', (int) $title->id)->isEmpty()) {
            throw ShelfException::titleHasNoExternalIds();
        }

        return DB::transaction(fn (): array => $this->synchronizer->sync($title, 'manual'));
    }

    public function setShelfPrimaryProvider(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        $data = $this->dataAccessManager->filterCurrentInput($title, $data);
        $provider = (string) $data['provider'];
        if (!$this->externalIdRepository->getOfTarget('title', (int) $title->id)->contains('provider', $provider)) {
            throw ShelfException::providerNotFound($provider);
        }

        return DB::transaction(function () use ($title, $provider): array {
            $this->titleRepository->update($title, ['primary_provider' => $provider]);
            $this->externalIdRepository->setPrimary('title', (int) $title->id, $provider);

            return $this->synchronizer->sync($title->refresh(), 'manual');
        });
    }

    public function mergeShelfTitles(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $keep = $this->findTitle($data['keep_title_id'] ?? null);
        $merge = $this->findTitle($data['merge_title_id'] ?? null);
        if ((int) $keep->id === (int) $merge->id) {
            throw ShelfException::mergeSameTitle();
        }

        return DB::transaction(function () use ($keep, $merge): bool {
            $names = $keep->names()->get()->map->only(['name', 'locale', 'is_primary'])->all();
            foreach ([$merge->name, $merge->original_name, ...$merge->names()->pluck('name')->all()] as $name) {
                if (filled($name)) {
                    $names[] = ['name' => $name, 'locale' => null, 'is_primary' => false];
                }
            }
            $this->titleRepository->syncNames($keep, $names);
            $this->mergeRepository->mergeGenresAndPlatforms($keep, $merge);
            $this->externalIdRepository->moveTarget('title', (int) $merge->id, (int) $keep->id);
            $this->imageRepository->moveImages('title', (int) $merge->id, (int) $keep->id);
            $this->personRepository->moveCredits((int) $merge->id, (int) $keep->id);
            $this->mergeRepository->mergeSeasons($keep, $merge);
            $this->recordRepository->moveUserRecords((int) $merge->id, (int) $keep->id);
            $this->titleRepository->delete($merge->id);

            event(new MergeShelfTitlesEvent($keep->refresh(), (int) $merge->id, (string) $merge->name));

            return true;
        });
    }

    private function findTitle(string|int|null $id): ShelfTitle
    {
        if (!$id) {
            throw ShelfException::titleNotFound();
        }

        $title = $this->titleRepository->findById($id) ?? throw ShelfException::titleNotFound();
        $this->dataAccessManager->authorizeCurrentRow($title);

        return $title;
    }
}
