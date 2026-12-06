<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfUserTitle;

class ShelfRecordRepository implements ShelfRecordRepositoryInterface
{
    public function getUserTitleList(int $userId, int $pageNumber, int $pageSize, array $criteria = [], array $filters = [], array $sorts = []): LengthAwarePaginator
    {
        $query = ShelfUserTitle::query()
            ->with(['title', 'currentRun'])
            ->where('user_id', $userId)
            ->whereHas('title', function (Builder $title) use ($criteria): void {
                if (filled($criteria['type'] ?? null)) {
                    $title->where('type', $criteria['type']);
                }
                if (filled($criteria['keyword'] ?? null)) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim((string) $criteria['keyword'])).'%';
                    $title->where(fn (Builder $inner) => $inner->where('name', 'like', $like)->orWhere('original_name', 'like', $like));
                }
            });

        if (filled($criteria['status'] ?? null)) {
            $query->where('status', $criteria['status']);
        }

        if (($criteria['favorite'] ?? false) === true) {
            $query->where('is_favorite', true);
        }

        // The filter & sort panel: record fields, and title fields through the title relation (title.country).
        if ($filters) {
            $query->filter($filters);
        }

        if ($sorts) {
            $query->sort($sorts);
        }

        return $query->orderByDesc('updated_at')->orderByDesc('id')->paginate($pageSize, ['*'], 'page', $pageNumber);
    }

    public function countUserTitlesByStatus(int $userId): array
    {
        return ShelfUserTitle::query()
            ->where('user_id', $userId)
            ->whereHas('title')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    public function getUserTitlesByStatus(int $userId, array $statuses, int $limit): Collection
    {
        return ShelfUserTitle::query()
            ->with(['title', 'currentRun.lastUnit'])
            ->where('user_id', $userId)
            ->whereIn('status', $statuses)
            ->whereHas('title')
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();
    }

    public function getUserTitlesForTitles(int $userId, array $titleIds): Collection
    {
        if ($titleIds === []) {
            return new Collection;
        }

        return ShelfUserTitle::query()
            ->with('currentRun')
            ->where('user_id', $userId)
            ->whereIn('title_id', $titleIds)
            ->get()
            ->keyBy('title_id');
    }

    public function getTitleIdsOfUser(int $userId, ?array $statuses = null): array
    {
        return ShelfUserTitle::query()
            ->where('user_id', $userId)
            ->when($statuses !== null, fn (Builder $query) => $query->whereIn('status', $statuses))
            ->pluck('title_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    public function findUserTitle(int $userId, int $titleId): ?ShelfUserTitle
    {
        return ShelfUserTitle::query()->where('user_id', $userId)->where('title_id', $titleId)->first();
    }

    public function findUserTitleById(int|string $id): ?ShelfUserTitle
    {
        return ShelfUserTitle::find($id);
    }

    public function findUserTitleForUpdate(int $userId, int $titleId): ?ShelfUserTitle
    {
        return ShelfUserTitle::query()->where('user_id', $userId)->where('title_id', $titleId)->lockForUpdate()->first();
    }

    public function createUserTitle(array $data): ShelfUserTitle
    {
        return ShelfUserTitle::create($data);
    }

    public function updateUserTitle(ShelfUserTitle $userTitle, array $data): bool
    {
        return $userTitle->updateOrFail($data);
    }

    public function deleteUserTitle(int|string $id): bool
    {
        return (bool) ShelfUserTitle::findOrFail($id)->deleteOrFail();
    }

    public function findRunById(int|string $id): ?ShelfRun
    {
        return ShelfRun::find($id);
    }

    public function findRunByIdForUpdate(int|string $id): ?ShelfRun
    {
        return ShelfRun::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function nextRunNo(ShelfUserTitle $userTitle): int
    {
        return (int) ShelfRun::query()->where('user_title_id', $userTitle->id)->max('run_no') + 1;
    }

    public function createRun(array $data): ShelfRun
    {
        return ShelfRun::create($data);
    }

    public function updateRun(ShelfRun $run, array $data): bool
    {
        return $run->updateOrFail($data);
    }

    public function deleteRun(int|string $id): bool
    {
        return (bool) ShelfRun::findOrFail($id)->deleteOrFail();
    }

    public function getRuns(ShelfUserTitle $userTitle): Collection
    {
        return ShelfRun::query()->where('user_title_id', $userTitle->id)->orderBy('run_no')->get();
    }

    public function getRunLogs(ShelfRun $run): Collection
    {
        return ShelfLog::query()->where('run_id', $run->id)->get()->keyBy('unit_id');
    }

    public function findLog(ShelfRun $run, int $unitId): ?ShelfLog
    {
        return ShelfLog::query()->where('run_id', $run->id)->where('unit_id', $unitId)->first();
    }

    public function upsertLog(ShelfRun $run, int $unitId, array $data): ShelfLog
    {
        $log = $this->findLog($run, $unitId);
        if ($log === null) {
            return ShelfLog::create([...$data, 'run_id' => $run->id, 'user_id' => $run->user_id, 'unit_id' => $unitId]);
        }
        $log->updateOrFail($data);

        return $log;
    }

    public function deleteLog(ShelfRun $run, int $unitId): void
    {
        ShelfLog::query()->where('run_id', $run->id)->where('unit_id', $unitId)->delete();
    }

    public function completeUnits(ShelfRun $run, array $unitIds): void
    {
        if ($unitIds === []) {
            return;
        }
        ShelfLog::query()->where('run_id', $run->id)->whereIn('unit_id', $unitIds)->update(['is_completed' => true]);
        $existing = ShelfLog::query()->where('run_id', $run->id)->whereIn('unit_id', $unitIds)->pluck('unit_id')->all();
        $now = now();
        $rows = array_map(fn (int $unitId): array => [
            'run_id' => $run->id,
            'user_id' => $run->user_id,
            'unit_id' => $unitId,
            'is_completed' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values(array_diff($unitIds, array_map('intval', $existing))));
        foreach (array_chunk($rows, 500) as $chunk) {
            ShelfLog::query()->insert($chunk);
        }
    }

    public function countCompletedLogs(ShelfRun $run, array $unitIds): int
    {
        if ($unitIds === []) {
            return 0;
        }

        return ShelfLog::query()->where('run_id', $run->id)->where('is_completed', true)->whereIn('unit_id', $unitIds)->count();
    }

    public function getFollowersOfTitles(array $titleIds, array $statuses): Collection
    {
        if ($titleIds === []) {
            return new Collection;
        }

        return ShelfUserTitle::withoutGlobalScope('data_permission')
            ->whereIn('title_id', $titleIds)
            ->whereIn('status', $statuses)
            ->get();
    }

    public function moveUserRecords(int $fromTitleId, int $toTitleId): void
    {
        $from = ShelfUserTitle::withoutGlobalScope('data_permission')->where('title_id', $fromTitleId)->get();
        foreach ($from as $userTitle) {
            $target = ShelfUserTitle::withoutGlobalScope('data_permission')
                ->where('user_id', $userTitle->user_id)->where('title_id', $toTitleId)->first();
            if ($target === null) {
                $userTitle->updateOrFail(['title_id' => $toTitleId]);
                ShelfRun::query()->where('user_title_id', $userTitle->id)->update(['title_id' => $toTitleId]);

                continue;
            }
            // Both titles are on this user's shelf: the runs of the merged title follow those of the kept one.
            $next = (int) ShelfRun::query()->where('user_title_id', $target->id)->max('run_no');
            foreach (ShelfRun::query()->where('user_title_id', $userTitle->id)->orderBy('run_no')->get() as $run) {
                $run->updateOrFail(['user_title_id' => $target->id, 'title_id' => $toTitleId, 'run_no' => ++$next]);
            }
            $target->updateOrFail([
                'rating' => $target->rating ?? $userTitle->rating,
                'is_favorite' => $target->is_favorite || $userTitle->is_favorite,
                'note' => $target->note ?? $userTitle->note,
                'current_run_id' => $target->current_run_id ?? $userTitle->current_run_id,
            ]);
            $userTitle->deleteOrFail();
        }
    }
}
