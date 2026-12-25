<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\DataPermission\Traits\ResolvesFrontendConfig;
use PluginPlatform\Core\Mechanisms\Dictionary\Contracts\DictionaryContract;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Pipeline\Services\DataPipelineService;
use PluginPlatform\Core\Mechanisms\Setting\Contracts\SettingContract;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfFavoriteState;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Jobs\CacheShelfImagesJob;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Services\Internal\ShelfProgressCalculator;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordPresenter;
use PluginPlatform\Shelf\Services\Internal\ShelfRecordWriter;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;

/**
 * The signed-in user's own shelf (resource shelf.record, row scope 'own' on user_id). Every query here is also
 * limited to the signed-in user, so My Shelf never shows another user's records.
 *
 * A run is one viewing; units are logged in any order; a log may keep the position inside a unit and becomes
 * completed at shelf_auto_complete_percent of the unit's length.
 */
class ShelfRecordService extends BaseService implements ShelfRecordServiceInterface
{
    use ResolvesFrontendConfig;

    /** Fields a user may change on their shelf record and on a watch record. */
    private const USER_TITLE_WRITABLE_FIELDS = ['status', 'rating', 'is_favorite', 'note'];

    private const RUN_WRITABLE_FIELDS = ['status', 'platform', 'note'];

    private const ACTIVE_STATUSES = ['interested', 'waiting', 'in_progress'];

    public function __construct(
        private readonly ShelfRecordRepositoryInterface $recordRepository,
        private readonly ShelfTitleRepositoryInterface $titleRepository,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfTitleCardBuilder $cardBuilder,
        private readonly ShelfRecordPresenter $recordPresenter,
        private readonly ShelfProgressCalculator $progressCalculator,
        private readonly ShelfRecordWriter $recordWriter,
        private readonly DataAccessManager $dataAccessManager,
        private readonly SettingContract $settingService,
        private readonly EnumParserService $enumParserService,
        private readonly DictionaryContract $dictionaryService,
    ) {}

    /**
     * @standard-exception list.service: the repository requires the signed-in user's id before the four list arguments, so My Shelf never lists another user's records.
     */
    public function getShelfRecordList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $paginator = $this->recordRepository->getShelfRecordList(
            $this->userId(),
            $data['pageNumber'] ?? 1,
            $data['pageSize'] ?? 10,
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
        );

        $records = $paginator->getCollection()->filter(fn (ShelfUserTitle $record): bool => $record->title !== null)->values();
        $cards = $this->cardBuilder->build($records->map(fn (ShelfUserTitle $record): ShelfTitle => $record->title)->all(), $this->userId());
        $items = [];
        foreach ($records as $index => $record) {
            $items[] = $this->dataAccessManager->projectCurrentOutput([
                ...$cards[$index],
                // Titles in progress show their next episode, as the dashboard's Continue Watching does.
                'next_unit' => $this->nextUnit($record),
                'abilities' => $this->dataAccessManager->resolveCurrentRowAbilities($record),
            ]);
        }

        return [
            'titles' => $items,
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfRecordFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $filters = DataPipelineService::process('filters.shelf_record_list', $this->buildShelfRecordFilterSortList('filters'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($filters);
    }

    public function getShelfRecordFrontendConfig(): array
    {
        return $this->currentFrontendConfig();
    }

    public function getShelfRecordSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $sorts = DataPipelineService::process('sorts.shelf_record_list', $this->buildShelfRecordFilterSortList('sorts'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($sorts);
    }

    public function getShelfHomeSummary(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $userId = $this->userId();
        $continue = $this->recordRepository->getUserTitlesByStatus($userId, [ShelfUserTitleStatus::IN_PROGRESS->value], 20);
        $titles = $continue->map(fn (ShelfUserTitle $record): ?ShelfTitle => $record->title)->filter()->values();
        $cards = $this->cardBuilder->build($titles->all(), $userId);
        foreach ($titles as $index => $title) {
            $run = $continue[$index]->currentRun;
            $cards[$index]['progress'] = $run === null ? null : $this->progressCalculator->evaluate($title, $run);
            $next = $cards[$index]['progress']['next_unit_id'] ?? null;
            $cards[$index]['next_unit'] = $next === null ? null : $this->unitSummary($this->seasonRepository->findUnitById($next));
        }

        return [
            'counts' => $this->recordRepository->countUserTitlesByStatus($userId),
            'continue' => $cards,
            'updates' => $this->releaseItems($userId, now()->startOfDay()->subDay(), now()->endOfDay()->addDays(7)),
            // Setting shelf_infinite_scroll: the poster wall loads the next page on scroll instead of a Load More button.
            'infinite_scroll' => filter_var($this->settingService->getSettingValueByKey('shelf_infinite_scroll', true), FILTER_VALIDATE_BOOL),
        ];
    }

    public function saveShelfUserTitle(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        $input = array_intersect_key($data, array_flip(self::USER_TITLE_WRITABLE_FIELDS));

        return DB::transaction(function () use ($title, $input): array {
            $record = $this->ensureRecord($title, $input['status'] ?? null);
            if (in_array($input['status'] ?? null, [ShelfUserTitleStatus::DROPPED, ShelfUserTitleStatus::DROPPED->value], true) && $record->currentRun !== null
                && in_array($record->currentRun->status, [ShelfRunStatus::IN_PROGRESS, ShelfRunStatus::IN_PROGRESS->value], true)) {
                $this->recordRepository->updateRun($record->currentRun, ['status' => ShelfRunStatus::DROPPED->value]);
            }
            $this->recordRepository->updateUserTitle($record, $input);

            return $this->result($title);
        });
    }

    public function removeShelfUserTitle(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        $record = $this->recordRepository->findUserTitle($this->userId(), (int) $title->id) ?? throw ShelfException::recordNotFound();
        $this->dataAccessManager->authorizeCurrentRow($record);

        return $this->recordRepository->deleteUserTitle($record->id);
    }

    public function markShelfTitleWatched(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);

        return DB::transaction(function () use ($title): array {
            $this->ensureRecord($title, ShelfUserTitleStatus::IN_PROGRESS->value);
            $this->recordWriter->markWatched($title, $this->userId());

            return $this->result($title);
        });
    }

    public function plusOneShelfRun(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);

        return DB::transaction(function () use ($title): array {
            $record = $this->ensureRecord($title, ShelfUserTitleStatus::IN_PROGRESS->value);
            $run = $this->currentRunFor($record, $title);
            $next = $this->progressCalculator->evaluate($title, $run)['next_unit_id'];
            if ($next === null) {
                return [...$this->result($title), 'unit' => null, 'unreleased' => false];
            }

            $unit = $this->seasonRepository->findUnitById($next) ?? throw ShelfException::unitNotFound();
            $this->recordRepository->upsertLog($run, (int) $unit->id, ['is_completed' => true]);
            $this->recordRepository->updateRun($run, ['last_unit_id' => $unit->id]);
            $this->progressCalculator->refresh($title, $run->refresh(), $record->refresh());

            return [...$this->result($title), 'unit' => $this->unitSummary($unit), 'unreleased' => !$this->isReleased($title, $unit)];
        });
    }

    public function startShelfRun(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $title = $this->findTitle($data['title_id'] ?? null);
        $seasonId = isset($data['season_id']) ? (int) $data['season_id'] : null;
        if ($seasonId !== null) {
            $season = $this->seasonRepository->findSeasonById($seasonId);
            if ($season === null || (int) $season->title_id !== (int) $title->id) {
                throw ShelfException::seasonNotFound();
            }
        }

        return DB::transaction(function () use ($title, $seasonId, $data): array {
            $record = $this->ensureRecord($title, ShelfUserTitleStatus::IN_PROGRESS->value);
            $run = $this->createRun($record, $title, $seasonId, $data['platform'] ?? null);
            $this->recordRepository->updateUserTitle($record, ['status' => ShelfUserTitleStatus::IN_PROGRESS->value, 'current_run_id' => $run->id]);

            return [...$this->result($title), 'run_id' => $run->id];
        });
    }

    public function setShelfCurrentRun(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);
        $status = match ($run->status) {
            ShelfRunStatus::COMPLETED, ShelfRunStatus::COMPLETED->value => ShelfUserTitleStatus::COMPLETED->value,
            ShelfRunStatus::DROPPED, ShelfRunStatus::DROPPED->value => ShelfUserTitleStatus::DROPPED->value,
            default => ShelfUserTitleStatus::IN_PROGRESS->value,
        };
        $this->recordRepository->updateUserTitle($record, ['current_run_id' => $run->id, 'status' => $status]);

        return $this->result($title);
    }

    public function updateShelfRun(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);
        $input = array_intersect_key($data, array_flip(self::RUN_WRITABLE_FIELDS));

        return DB::transaction(function () use ($run, $record, $title, $input): array {
            $this->recordRepository->updateRun($run, $input);
            if (isset($input['status']) && (int) $record->current_run_id === (int) $run->id) {
                $this->recordRepository->updateUserTitle($record, ['status' => match ($input['status']) {
                    ShelfRunStatus::COMPLETED, ShelfRunStatus::COMPLETED->value => ShelfUserTitleStatus::COMPLETED->value,
                    ShelfRunStatus::DROPPED, ShelfRunStatus::DROPPED->value => ShelfUserTitleStatus::DROPPED->value,
                    default => ShelfUserTitleStatus::IN_PROGRESS->value,
                }]);
            }

            return $this->result($title);
        });
    }

    public function deleteShelfRun(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);

        return DB::transaction(function () use ($run, $record, $title): array {
            $wasCurrent = (int) $record->current_run_id === (int) $run->id;
            $this->recordRepository->deleteRun($run->id);
            if ($wasCurrent) {
                $latest = $this->recordRepository->getRuns($record)->last();
                $this->recordRepository->updateUserTitle($record, ['current_run_id' => $latest?->id]);
            }

            return $this->result($title);
        });
    }

    public function toggleShelfUnit(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);
        $unit = $this->findUnitOfRun($title, $run, $data['unit_id'] ?? null);
        $completed = filter_var($data['is_completed'] ?? true, FILTER_VALIDATE_BOOL);

        return DB::transaction(function () use ($run, $record, $title, $unit, $completed): array {
            if ($completed) {
                $this->recordRepository->upsertLog($run, (int) $unit->id, ['is_completed' => true]);
                $this->recordRepository->updateRun($run, ['last_unit_id' => $unit->id]);
            } else {
                $this->recordRepository->deleteLog($run, (int) $unit->id);
            }
            $this->progressCalculator->refresh($title, $run->refresh(), $record->refresh());

            return [...$this->result($title), 'unreleased' => $completed && !$this->isReleased($title, $unit)];
        });
    }

    public function markShelfUnitsUpTo(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);
        $unit = $this->findUnitOfRun($title, $run, $data['unit_id'] ?? null);

        return DB::transaction(function () use ($run, $record, $title, $unit): array {
            $ids = [];
            foreach ($this->progressCalculator->scopeUnits($title, $run->season_id) as $scopeUnit) {
                if ($scopeUnit->counts_toward_progress || (int) $scopeUnit->id === (int) $unit->id) {
                    $ids[] = (int) $scopeUnit->id;
                }
                if ((int) $scopeUnit->id === (int) $unit->id) {
                    break;
                }
            }
            $this->recordRepository->completeUnits($run, $ids);
            $this->recordRepository->updateRun($run, ['last_unit_id' => $unit->id]);
            $this->progressCalculator->refresh($title, $run->refresh(), $record->refresh());

            return [...$this->result($title), 'unreleased' => !$this->isReleased($title, $unit)];
        });
    }

    public function saveShelfUnitPosition(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        [$run, $record, $title] = $this->findRun($data['run_id'] ?? null);
        $unit = $this->findUnitOfRun($title, $run, $data['unit_id'] ?? null);
        $position = (int) $data['position_value'];
        $positionUnit = $data['position_unit'] ?? ShelfMeasureUnit::SECOND->value;
        $length = isset($data['length_value']) ? (int) $data['length_value'] : $this->unitLength($title, $unit, $positionUnit);

        return DB::transaction(function () use ($run, $record, $title, $unit, $position, $positionUnit, $length): array {
            $percent = max(1, (int) $this->settingService->getSettingValueByKey('shelf_auto_complete_percent', 95));
            $completed = in_array($positionUnit, [ShelfMeasureUnit::PERCENT, ShelfMeasureUnit::PERCENT->value], true)
                ? $position >= $percent
                : ($length !== null && $length > 0 && $position * 100 >= $length * $percent);

            $this->recordRepository->upsertLog($run, (int) $unit->id, [
                'is_completed' => $completed,
                'position_value' => $position,
                'position_unit' => $positionUnit,
                'length_value' => $length,
            ]);
            $this->recordRepository->updateRun($run, ['last_unit_id' => $unit->id]);
            $this->progressCalculator->refresh($title, $run->refresh(), $record->refresh());

            return [...$this->result($title), 'is_completed' => $completed];
        });
    }

    /** Shelf row of the user for a title; created with the given status when missing. */
    private function ensureRecord(ShelfTitle $title, ?string $status): ShelfUserTitle
    {
        $record = $this->recordRepository->findUserTitleForUpdate($this->userId(), (int) $title->id);
        if ($record !== null) {
            $this->dataAccessManager->authorizeCurrentRow($record);

            return $record;
        }

        $record = $this->recordRepository->createUserTitle([
            'user_id' => $this->userId(),
            'title_id' => $title->id,
            'status' => $status ?? ShelfUserTitleStatus::INTERESTED->value,
        ]);

        // Image cache mode 'library': pictures of titles someone keeps are stored locally.
        if ($this->settingService->getSettingValueByKey('shelf_image_cache_mode', 'library') !== 'none') {
            CacheShelfImagesJob::dispatch('title', [(int) $title->id])->afterCommit();
        }

        return $record;
    }

    private function currentRunFor(ShelfUserTitle $record, ShelfTitle $title): ShelfRun
    {
        $run = $record->currentRun;
        if ($run !== null && !in_array($run->status, [ShelfRunStatus::DROPPED, ShelfRunStatus::DROPPED->value], true)) {
            return $run;
        }

        return $this->createRun($record, $title, null);
    }

    private function createRun(ShelfUserTitle $record, ShelfTitle $title, ?int $seasonId, ?string $platform = null): ShelfRun
    {
        $run = $this->recordRepository->createRun([
            'user_title_id' => $record->id,
            'user_id' => $record->user_id,
            'title_id' => $title->id,
            'season_id' => $seasonId,
            'run_no' => $this->recordRepository->nextRunNo($record),
            'status' => ShelfRunStatus::IN_PROGRESS->value,
            'platform' => $platform,
        ]);
        $this->recordRepository->updateUserTitle($record, ['current_run_id' => $run->id]);
        $record->setRelation('currentRun', $run);

        return $run;
    }

    /** @return array{0: ShelfRun, 1: ShelfUserTitle, 2: ShelfTitle} */
    private function findRun(string|int|null $id): array
    {
        $run = $id ? $this->recordRepository->findRunById($id) : null;
        if ($run === null || (int) $run->user_id !== $this->userId()) {
            throw ShelfException::runNotFound();
        }

        $record = $this->recordRepository->findUserTitleById($run->user_title_id) ?? throw ShelfException::runNotFound();
        $this->dataAccessManager->authorizeCurrentRow($record);
        $title = $this->titleRepository->findById($run->title_id) ?? throw ShelfException::titleNotFound();

        return [$run, $record, $title];
    }

    private function findUnitOfRun(ShelfTitle $title, ShelfRun $run, string|int|null $unitId): ShelfUnit
    {
        $unit = $unitId ? $this->seasonRepository->findUnitById($unitId) : null;
        if ($unit === null || (int) $unit->title_id !== (int) $title->id) {
            throw ShelfException::unitNotFound();
        }
        if ($run->season_id !== null && (int) $unit->season_id !== (int) $run->season_id) {
            throw ShelfException::unitNotInRun();
        }

        return $unit;
    }

    private function findTitle(string|int|null $id): ShelfTitle
    {
        if (!$id) {
            throw ShelfException::titleNotFound();
        }

        return $this->titleRepository->findById($id) ?? throw ShelfException::titleNotFound();
    }

    private function isReleased(ShelfTitle $title, ShelfUnit $unit): bool
    {
        $units = $this->progressCalculator->scopeUnits($title, (int) $unit->season_id);

        return $this->progressCalculator->releasedMap($title, $title->seasons()->get(), $units)[$unit->id] ?? false;
    }

    /**
     * Length of a unit in the position's measure: its own length, else the title's typical length. Video lengths are
     * stored in seconds (length_unit 'second'); a length in another measure cannot judge a position in seconds.
     */
    private function unitLength(ShelfTitle $title, ShelfUnit $unit, string $positionUnit): ?int
    {
        if (in_array($positionUnit, [ShelfMeasureUnit::PERCENT, ShelfMeasureUnit::PERCENT->value], true)) {
            return 100;
        }
        $value = $unit->length_value ?? $title->length_value;
        $unitOfLength = ($unit->length_value !== null ? $unit->length_unit : $title->length_unit) ?? ShelfMeasureUnit::SECOND->value;

        return $value === null || $unitOfLength !== $positionUnit ? null : (int) $value;
    }

    /** @return array<string, mixed>|null */
    private function unitSummary(?ShelfUnit $unit): ?array
    {
        if ($unit === null) {
            return null;
        }
        $season = $unit->season;

        return [
            'id' => $unit->id,
            'season_id' => $unit->season_id,
            'season_no' => $season?->season_no,
            'unit_no' => $unit->unit_no,
            'label' => $unit->label,
            'name' => $unit->name,
            'release_at' => $unit->release_at,
        ];
    }

    /** @return list<array<string, mixed>> units of the user's active titles released in the range */
    private function releaseItems(int $userId, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $titleIds = $this->recordRepository->getTitleIdsOfUser($userId, self::ACTIVE_STATUSES);
        if ($titleIds === []) {
            return [];
        }

        $units = $this->seasonRepository->getUnitsReleasedBetween(Carbon::instance($from), Carbon::instance($to), $titleIds);
        $titles = $units->map(fn (ShelfUnit $unit): ?ShelfTitle => $unit->title)->filter()->unique('id')->values();
        $cards = collect($this->cardBuilder->build($titles->all(), $userId))->keyBy('id');

        return $units->map(fn (ShelfUnit $unit): array => [
            ...($this->unitSummary($unit) ?? []),
            'released' => $unit->release_at !== null && $unit->release_at->isPast(),
            'title' => $cards->get($unit->title_id),
        ])->values()->all();
    }

    private function result(ShelfTitle $title): array
    {
        return [
            'card' => $this->cardBuilder->buildOne($title, $this->userId()),
            'record' => $this->recordPresenter->present($title, $this->userId()),
        ];
    }

    private function userId(): int
    {
        return (int) auth()->id();
    }

    /** Title fields go through the title relation; the Data Access field_map names their fields. */
    /** The next unit of a title in progress, or null. */
    private function nextUnit(ShelfUserTitle $record): ?array
    {
        if (!in_array($record->status, [ShelfUserTitleStatus::IN_PROGRESS, ShelfUserTitleStatus::IN_PROGRESS->value], true) || $record->currentRun === null) {
            return null;
        }
        $next = $this->progressCalculator->evaluate($record->title, $record->currentRun)['next_unit_id'];

        return $next === null ? null : $this->unitSummary($this->seasonRepository->findUnitById($next));
    }

    private function buildShelfRecordFilterSortList(string $type): array
    {
        $baseList = [
            [
                'label' => __('shelf::filter_sort.status'),
                'value' => 'status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfUserTitleStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.rating'), 'value' => 'rating', 'type' => 'number', 'show_in' => ['filters', 'sorts']],
            ['label' => __('shelf::filter_sort.name'), 'value' => 'title.name', 'type' => 'text', 'search' => true, 'show_in' => ['filters']],
            ['label' => __('shelf::filter_sort.original_name'), 'value' => 'title.original_name', 'type' => 'text', 'search' => true, 'show_in' => ['filters']],
            [
                'label' => __('shelf::filter_sort.favorite'),
                'value' => 'is_favorite',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfFavoriteState::class)['value'],
                'show_in' => ['filters'],
            ],
            [
                'label' => __('shelf::filter_sort.type'),
                'value' => 'title.type',
                'type' => 'dict',
                'options' => $this->dictionaryService->getDictionaryOptions('shelf_title_type') ?? [],
                'show_in' => ['filters'],
            ],
            [
                'label' => __('shelf::filter_sort.country'),
                'value' => 'title.country',
                'type' => 'dict',
                'options' => $this->dictionaryService->getDictionaryOptions('reference_country') ?? [],
                'show_in' => ['filters'],
            ],
            [
                'label' => __('shelf::filter_sort.release_status'),
                'value' => 'title.release_status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfReleaseStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.year'), 'value' => 'title.year', 'type' => 'number', 'show_in' => ['filters']],
            ['label' => __('shelf::filter_sort.first_release_date'), 'value' => 'title.first_release_date', 'type' => 'date', 'show_in' => ['filters']],
            ['label' => __('shelf::filter_sort.created_at'), 'value' => 'created_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
            ['label' => __('shelf::filter_sort.updated_at'), 'value' => 'updated_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
        ];

        $filtered = array_filter($baseList, fn ($item) => in_array($type, $item['show_in'], true));

        return array_values(array_map(fn ($item) => array_diff_key($item, ['show_in' => '']), $filtered));
    }
}
