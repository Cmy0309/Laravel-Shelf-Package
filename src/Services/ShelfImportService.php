<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Catalog\Data\ExternalRef;
use PluginPlatform\Shelf\Catalog\Data\TitleData;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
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
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function previewShelfTitle(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $refs = array_map(fn (array $ref): ExternalRef => ExternalRef::fromArray($ref), $data['refs']);
        $existing = $this->importer->findExisting($refs);
        if ($existing !== null) {
            return ['title_id' => $existing->id];
        }

        [$ref, $title] = $this->importer->fetchMain($refs);

        return ['title_id' => null, 'preview' => $this->present($ref, $title)];
    }

    /** The provider's detail as the preview dialog shows it: no ids of ours, image paths made absolute. */
    private function present(ExternalRef $ref, TitleData $title): array
    {
        $provider = $this->providerRegistry->get($ref->provider);
        $image = fn (string $kind): ?string => ($found = $title->image($kind)) !== null ? $provider->imageUrl($found->path, $kind) : null;

        return [
            'provider' => $ref->provider,
            'provider_label' => $provider->label(),
            'attribution' => $provider->attribution(),
            'external_url' => $ref->url ?? $provider->externalUrl($ref),
            'name' => $title->name,
            'original_name' => $title->originalName,
            'type' => $title->type,
            'year' => $title->year,
            'country' => $title->country,
            'release_status' => $title->releaseStatus,
            'first_release_date' => $title->firstReleaseDate,
            'total_units' => $title->totalUnits,
            'length_value' => $title->lengthValue,
            'length_unit' => $title->lengthUnit,
            'summary' => $title->summary,
            'ratings' => $title->rating !== null ? [[
                'provider' => $ref->provider,
                'provider_label' => $provider->label(),
                'rating' => $title->rating,
                'rating_count' => $title->ratingCount,
                'url' => $ref->url ?? $provider->externalUrl($ref),
            ]] : [],
            'genres' => array_map(fn (array $genre): string => $genre['label'] ?? $genre['value'], $title->genres),
            'poster_url' => $image('poster'),
            'backdrop_url' => $image('backdrop') ?? $image('banner'),
            'seasons' => array_map(fn ($season): array => [
                'season_no' => $season->seasonNo,
                'name' => $season->name,
                'unit_count' => $season->unitCount ?? count($season->units),
                'first_release_date' => $season->firstReleaseDate,
            ], $title->seasons),
            'has_seasons' => $title->seasons !== [] && !in_array($title->type, ShelfTitleManagementService::SINGLE_UNIT_TYPES, true),
            'credits' => array_map(fn ($credit): array => [
                'name' => $credit->person->name,
                'role' => $credit->role,
                'character_name' => $credit->characterName,
                'image_url' => $credit->person->image !== null ? $provider->imageUrl($credit->person->image->path, 'avatar') : null,
            ], array_slice($title->credits, 0, 15)),
        ];
    }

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
                    'needs_decision' => true,
                    'candidates' => $this->cardBuilder->build($result['candidates'], $userId),
                    'name' => $result['data']?->name,
                    'year' => $result['data']?->year,
                ];
            }

            $title = $result['title'] ?? throw ShelfException::titleNotFound();
            if (filled($data['status'] ?? null) && $userId !== null) {
                in_array($data['status'], [ShelfUserTitleStatus::COMPLETED, ShelfUserTitleStatus::COMPLETED->value], true)
                    ? $this->recordWriter->markWatched($title, $userId)
                    : $this->recordWriter->addToShelf($title, $userId, (string) $data['status']);
            }

            return [
                'status' => $result['status'],
                'needs_decision' => false,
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
                    in_array($data['status'], [ShelfUserTitleStatus::COMPLETED, ShelfUserTitleStatus::COMPLETED->value], true)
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
