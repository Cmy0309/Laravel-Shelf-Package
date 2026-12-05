<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Catalog\Data\ExternalRef;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImportServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleImporter;
use Throwable;

/**
 * Import of provider titles (the import dialog and the discover page) and the discover page's batch marking.
 */
class ShelfImportService extends BaseService implements ShelfImportServiceInterface
{
    public function __construct(
        private readonly ShelfTitleImporter $importer,
        private readonly ShelfRecordWriter $recordWriter,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfTitleCardBuilder $cardBuilder,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function importShelfTitle(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $refs = array_map(fn (array $ref): ExternalRef => ExternalRef::fromArray($ref), $data['refs']);
        $userId = $this->userId();

        return DB::transaction(function () use ($refs, $data, $userId): array {
            $result = $this->importer->import($refs, (string) ($data['decision'] ?? ShelfTitleImporter::DECISION_AUTO), isset($data['merge_title_id']) ? (int) $data['merge_title_id'] : null, $userId);

            if ($result['status'] === 'needs_decision') {
                return [
                    'status' => 'needs_decision',
                    'candidates' => $this->cardBuilder->build($result['candidates'], $userId),
                    'name' => $result['data']?->name,
                    'year' => $result['data']?->year,
                ];
            }

            $title = $result['title'] ?? throw ShelfException::titleNotFound();
            if (filled($data['status'] ?? null) && $userId !== null) {
                $data['status'] === ShelfUserTitleStatus::COMPLETED->value
                    ? $this->recordWriter->markWatched($title, $userId)
                    : $this->recordWriter->addToShelf($title, $userId, (string) $data['status']);
            }

            return [
                'status' => $result['status'],
                'title_id' => $title->id,
                'card' => $this->cardBuilder->buildOne($title->refresh(), $userId),
            ];
        });
    }

    public function batchMarkShelfTitles(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $userId = $this->userId() ?? throw ShelfException::recordNotFound();
        $done = [];
        $failed = [];
        foreach ($data['items'] as $index => $item) {
            try {
                $done[] = DB::transaction(function () use ($item, $userId, $data): int {
                    $title = $this->resolveTitle($item, $userId);
                    $data['status'] === ShelfUserTitleStatus::COMPLETED->value
                        ? $this->recordWriter->markWatched($title, $userId)
                        : $this->recordWriter->addToShelf($title, $userId, ShelfUserTitleStatus::INTERESTED->value);

                    return (int) $title->id;
                });
            } catch (Throwable $exception) {
                report($exception);
                $failed[] = ['index' => $index, 'message' => $exception->getMessage()];
            }
        }

        return ['title_ids' => $done, 'failed' => $failed];
    }

    private function resolveTitle(array $item, int $userId): ShelfTitle
    {
        if (!empty($item['title_id'])) {
            return $this->titleRepository->findById($item['title_id']) ?? throw ShelfException::titleNotFound();
        }

        $refs = array_map(fn (array $ref): ExternalRef => ExternalRef::fromArray($ref), $item['refs'] ?? []);
        if ($refs === []) {
            throw ShelfException::titleNotFound();
        }

        return $this->importer->import($refs, ShelfTitleImporter::DECISION_NEW_IF_UNKNOWN, null, $userId)['title']
            ?? throw ShelfException::titleNotFound();
    }

    private function userId(): ?int
    {
        return auth()->id() === null ? null : (int) auth()->id();
    }
}
