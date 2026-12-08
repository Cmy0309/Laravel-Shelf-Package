<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Shelf\Contracts\ShelfTitleDetailSourceContract;
use PluginPlatform\Shelf\DTO\ExternalRef;
use PluginPlatform\Shelf\DTO\TitleData;
use PluginPlatform\Shelf\Events\Shelf\ImportShelfTitleEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfTitle;
use Throwable;

/**
 * Internal: brings a provider title into the library without creating duplicates.
 *
 * 1. A reference already stored in shelf_external_ids → that title.
 * 2. After fetching the detail, a cross id (IMDb, TVDB, MAL) already stored → that title, the new provider is linked.
 * 3. Same exact name + year + type → the user decides (decision 'new' or 'merge' with merge_title_id); a batch
 *    import (decision 'new_if_unknown') skips this step and creates a new title.
 * Every other provider reference of the same card is fetched and merged as a supplementary source.
 */
final class ShelfTitleImporter
{
    public const DECISION_AUTO = 'auto';

    public const DECISION_NEW = 'new';

    public const DECISION_MERGE = 'merge';

    public const DECISION_NEW_IF_UNKNOWN = 'new_if_unknown';

    public function __construct(
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfTitleMerger $merger,
    ) {}

    /**
     * @param  list<ExternalRef>  $refs
     * @return array{status: string, title: ?ShelfTitle, candidates: list<ShelfTitle>, data: ?TitleData}
     */
    public function import(array $refs, string $decision, ?int $mergeTitleId, ?int $userId): array
    {
        $existing = $this->findExisting($refs);
        if ($existing !== null && $decision !== self::DECISION_MERGE) {
            $this->linkOthers($existing, $refs);

            return ['status' => 'existing', 'title' => $existing, 'candidates' => [], 'data' => null];
        }

        [$mainRef, $data] = $this->fetchMain($refs);

        $crossTitle = $this->findExisting($data->crossIds);
        $target = match (true) {
            $decision === self::DECISION_MERGE => $this->titleRepository->findById((int) $mergeTitleId) ?? throw ShelfException::titleNotFound(),
            $crossTitle !== null => $crossTitle,
            default => null,
        };

        if ($target === null && $decision === self::DECISION_AUTO) {
            $candidates = $this->candidates($data);
            if ($candidates !== []) {
                return ['status' => 'needs_decision', 'title' => null, 'candidates' => $candidates, 'data' => $data];
            }
        }

        if ($target !== null) {
            $this->merger->apply($target, $data);
            $title = $target;
        } else {
            $title = $this->merger->create($data, $userId);
        }

        $this->linkOthers($title, array_values(array_filter($refs, fn (ExternalRef $ref): bool => $ref->key() !== $mainRef->key())));
        event(new ImportShelfTitleEvent($title->refresh(), $mainRef->provider));

        return ['status' => 'imported', 'title' => $title, 'candidates' => [], 'data' => $data];
    }

    /** @param list<ExternalRef> $refs the library title of any of the references, if one is stored */
    public function findExisting(array $refs): ?ShelfTitle
    {
        $ids = $this->externalIdRepository->findTargetIds('title', array_map(fn (ExternalRef $ref): array => $ref->toArray(), $refs));
        foreach ($ids as $titleId) {
            $title = $this->titleRepository->findById($titleId);
            if ($title !== null) {
                return $title;
            }
        }

        return null;
    }

    /**
     * @param  list<ExternalRef>  $refs
     * @return array{0: ExternalRef, 1: TitleData} the first reference whose provider answered, with its detail
     */
    public function fetchMain(array $refs): array
    {
        $lastError = null;
        foreach ($refs as $ref) {
            if (!$this->providerRegistry->has($ref->provider)) {
                continue;
            }
            $provider = $this->providerRegistry->get($ref->provider);
            if (!$provider instanceof ShelfTitleDetailSourceContract || !$provider->isConfigured()) {
                continue;
            }
            try {
                return [$ref, $provider->fetchTitle($ref->externalType, $ref->externalId)];
            } catch (Throwable $exception) {
                $lastError = $exception;
            }
        }

        throw $lastError instanceof ShelfException ? $lastError : ShelfException::providerRequestFailed($refs[0]->provider ?? '-', $lastError);
    }

    /** @param list<ExternalRef> $refs other providers of the same card: fetched and merged, failures ignored */
    private function linkOthers(ShelfTitle $title, array $refs): void
    {
        foreach ($refs as $ref) {
            if ($this->externalIdRepository->find('title', $ref->provider, $ref->externalType, $ref->externalId) !== null
                || !$this->providerRegistry->has($ref->provider)) {
                continue;
            }
            $provider = $this->providerRegistry->get($ref->provider);
            if (!$provider instanceof ShelfTitleDetailSourceContract || !$provider->isConfigured()) {
                continue;
            }
            try {
                $this->merger->apply($title->refresh(), $provider->fetchTitle($ref->externalType, $ref->externalId));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /** @return list<ShelfTitle> */
    private function candidates(TitleData $data): array
    {
        $found = [];
        foreach (array_filter([$data->name, $data->originalName]) as $name) {
            foreach ($this->titleRepository->findByExactName($name, $data->year, $data->type) as $title) {
                $found[$title->id] = $title;
            }
        }

        return array_values($found);
    }
}
