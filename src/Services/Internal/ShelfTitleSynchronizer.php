<?php

namespace PluginPlatform\Shelf\Services\Internal;

use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Shelf\Contracts\ShelfTitleDetailSourceContract;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfSyncStatus;
use PluginPlatform\Shelf\Events\Shelf\SyncShelfTitleEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfTitle;
use Throwable;

/**
 * Internal: refreshes titles from their providers (the "sync" button and the shelf:sync-* commands) and moves
 * released-up-to forward from unit release times (shelf:advance-releases). It runs without a signed-in user.
 */
final class ShelfTitleSynchronizer
{
    public function __construct(
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfSyncRunRepositoryInterface $syncRunRepository,
        private readonly ShelfTitleMerger $merger,
        private readonly ShelfSeasonWriter $seasonWriter,
        private readonly SettingContract $settings,
    ) {}

    /**
     * shelf:sync-title: one title by id; the provider errors are joined into one line.
     *
     * @return array{status: string, changes: string, errors: string}
     */
    public function syncTitleById(int $titleId): array
    {
        $title = $this->titleRepository->findById((string) $titleId) ?? throw ShelfException::titleNotFound();
        $result = $this->sync($title, 'command');

        return [
            'status' => $result['status'],
            'changes' => implode(', ', $result['changes']) ?: '-',
            'errors' => implode('; ', array_map(fn (string $provider, string $error): string => $provider.': '.$error, array_keys($result['errors']), $result['errors'])) ?: '-',
        ];
    }

    /**
     * shelf:sync-ongoing: skipped (all counts 0) while the scheduled sync is turned off, unless forced.
     *
     * @return array{titles: int, changed: int, failed: int}
     */
    public function syncOngoingFromCommand(bool $force): array
    {
        if (!$force && !filter_var($this->settings->getSettingValueByKey('shelf_sync_ongoing_enabled', true), FILTER_VALIDATE_BOOL)) {
            return ['titles' => 0, 'changed' => 0, 'failed' => 0];
        }

        return $this->syncOngoing($force ? 'command' : 'schedule');
    }

    /**
     * Fetches the title from every provider it is linked to (primary first) and merges each.
     *
     * @return array{status: string, changes: list<string>, errors: array<string, string>}
     */
    public function sync(ShelfTitle $title, string $trigger, bool $record = true): array
    {
        $startedAt = now();
        $changes = [];
        $errors = [];
        $tried = 0;

        foreach ($this->linkedSources($title) as [$externalId, $provider]) {
            $tried++;
            try {
                $data = $provider->fetchTitle($externalId->external_type, $externalId->external_id);
                $changes = [...$changes, ...$this->merger->apply($title->refresh(), $data)];
            } catch (Throwable $exception) {
                $errors[$externalId->provider] = mb_substr($exception->getMessage(), 0, 900);
                $this->externalIdRepository->update($externalId, [
                    'last_synced_at' => now(),
                    'sync_status' => ShelfSyncStatus::FAILED->value,
                    'sync_error' => $errors[$externalId->provider],
                ]);
            }
        }

        $status = match (true) {
            $errors === [] => ShelfSyncStatus::SUCCESS->value,
            count($errors) < $tried => ShelfSyncStatus::PARTIAL->value,
            default => ShelfSyncStatus::FAILED->value,
        };
        $changes = array_values(array_unique($changes));

        if ($record) {
            $this->syncRunRepository->create([
                'trigger' => $trigger,
                'title_id' => $title->id,
                'status' => $status,
                'title_count' => 1,
                'changed_count' => $changes === [] ? 0 : 1,
                'failed_count' => in_array($status, [ShelfSyncStatus::FAILED, ShelfSyncStatus::FAILED->value], true) ? 1 : 0,
                'message' => $errors === [] ? null : json_encode($errors, JSON_UNESCAPED_UNICODE),
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);
        }
        if ($changes !== []) {
            event(new SyncShelfTitleEvent($title->refresh(), $changes));
        }

        return ['status' => $status, 'changes' => $changes, 'errors' => $errors];
    }

    /** Syncs every unfinished title with a provider; one sync-run row sums it up. */
    public function syncOngoing(string $trigger = 'schedule'): array
    {
        $startedAt = now();
        $titles = $this->titleRepository->getSyncableTitles([
            ShelfReleaseStatus::UPCOMING->value,
            ShelfReleaseStatus::ONGOING->value,
            ShelfReleaseStatus::HIATUS->value,
        ]);
        $changed = 0;
        $failed = 0;
        $messages = [];
        foreach ($titles as $title) {
            $result = $this->sync($title, $trigger, false);
            $changed += $result['changes'] === [] ? 0 : 1;
            if (in_array($result['status'], [ShelfSyncStatus::FAILED, ShelfSyncStatus::FAILED->value], true)) {
                $failed++;
                $messages[$title->id] = $result['errors'];
            }
        }

        $this->syncRunRepository->create([
            'trigger' => $trigger,
            'status' => $failed === 0 ? ShelfSyncStatus::SUCCESS->value : ($failed < $titles->count() ? ShelfSyncStatus::PARTIAL->value : ShelfSyncStatus::FAILED->value),
            'title_count' => $titles->count(),
            'changed_count' => $changed,
            'failed_count' => $failed,
            'message' => $messages === [] ? null : mb_substr((string) json_encode($messages, JSON_UNESCAPED_UNICODE), 0, 60000),
            'started_at' => $startedAt,
            'finished_at' => now(),
        ]);

        return ['titles' => $titles->count(), 'changed' => $changed, 'failed' => $failed];
    }

    /** Moves released_up_to forward from release times and starts upcoming titles whose date has come. */
    public function advanceReleases(): int
    {
        $changed = 0;
        foreach ($this->seasonRepository->getSeasonsToAdvance() as $season) {
            if ($this->seasonWriter->raiseReleasedUpTo($season, $this->seasonRepository->countReleasedUnits($season, now()), 'schedule')) {
                $changed++;
            }
        }
        foreach ($this->titleRepository->getTitlesToStart() as $title) {
            $this->titleRepository->update($title, ['release_status' => ShelfReleaseStatus::ONGOING->value]);
            $changed++;
        }

        return $changed;
    }

    /** @return list<array{0: ShelfExternalId, 1: ShelfTitleDetailSourceContract}> linked providers that can fetch a detail, primary first */
    private function linkedSources(ShelfTitle $title): array
    {
        $order = [$title->primary_provider, ...$this->merger->providerOrder($title->type, $title->country)];
        $rank = fn (string $name): int => ($index = array_search($name, $order, true)) === false ? 999 : $index;

        $sources = [];
        foreach ($this->externalIdRepository->getOfTarget('title', (int) $title->id) as $externalId) {
            if (!$this->providerRegistry->has($externalId->provider)) {
                continue;
            }
            $provider = $this->providerRegistry->get($externalId->provider);
            if ($provider instanceof ShelfTitleDetailSourceContract && $provider->isConfigured()) {
                $sources[] = [$externalId, $provider];
            }
        }
        usort($sources, fn (array $a, array $b): int => $rank($a[0]->provider) <=> $rank($b[0]->provider));

        return $sources;
    }
}
