<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfUserTitle;

interface ShelfRecordRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, ShelfUserTitle>
     *
     * @standard-exception list.repository: My Shelf requires the user id in addition to pagination, filters and sorts, so it only lists the signed-in user's records.
     */
    public function getShelfRecordList(int $userId, int $pageNumber, int $pageSize, array $filters = [], array $sorts = []): LengthAwarePaginator;

    /** @return array<string, int> user title count per status */
    public function countUserTitlesByStatus(int $userId): array;

    /** @return Collection<int, ShelfUserTitle> */
    public function getUserTitlesByStatus(int $userId, array $statuses, int $limit): Collection;

    /** @return Collection<int, ShelfUserTitle> user titles of the given titles, keyed by title id */
    public function getUserTitlesForTitles(int $userId, array $titleIds): Collection;

    /** @return list<int> title ids on the user's shelf with one of the statuses */
    public function getTitleIdsOfUser(int $userId, ?array $statuses = null): array;

    public function findUserTitle(int $userId, int $titleId): ?ShelfUserTitle;

    public function findUserTitleById(int|string $id): ?ShelfUserTitle;

    public function findUserTitleForUpdate(int $userId, int $titleId): ?ShelfUserTitle;

    public function createUserTitle(array $data): ShelfUserTitle;

    public function updateUserTitle(ShelfUserTitle $userTitle, array $data): bool;

    public function deleteUserTitle(int|string $id): bool;

    public function findRunById(int|string $id): ?ShelfRun;

    public function findRunByIdForUpdate(int|string $id): ?ShelfRun;

    public function nextRunNo(ShelfUserTitle $userTitle): int;

    public function createRun(array $data): ShelfRun;

    public function updateRun(ShelfRun $run, array $data): bool;

    public function deleteRun(int|string $id): bool;

    /** @return Collection<int, ShelfRun> */
    public function getRuns(ShelfUserTitle $userTitle): Collection;

    /** @return Collection<int, ShelfLog> logs of a run keyed by unit id */
    public function getRunLogs(ShelfRun $run): Collection;

    public function findLog(ShelfRun $run, int $unitId): ?ShelfLog;

    public function upsertLog(ShelfRun $run, int $unitId, array $data): ShelfLog;

    public function deleteLog(ShelfRun $run, int $unitId): void;

    /** @param list<int> $unitIds */
    public function completeUnits(ShelfRun $run, array $unitIds): void;

    public function countCompletedLogs(ShelfRun $run, array $unitIds): int;

    /** @return Collection<int, ShelfUserTitle> users following a title (for release reminders), without Data Access */
    public function getFollowersOfTitles(array $titleIds, array $statuses): Collection;

    /** Moves the user records of one title to another (title merge). */
    public function moveUserRecords(int $fromTitleId, int $toTitleId): void;
}
