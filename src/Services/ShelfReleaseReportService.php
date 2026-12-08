<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Mechanisms\EnumParser\Services\EnumParserService;
use PluginPlatform\Core\Mechanisms\Pipeline\Services\DataPipelineService;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Enums\ShelfReportStatus;
use PluginPlatform\Shelf\Events\Shelf\HandleShelfReleaseReportEvent;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Services\Internal\ShelfSeasonWriter;

/**
 * "This has been released up to N": a user reports a newer released position of a season; an editor accepts
 * (released_up_to is raised, source 'report') or rejects it.
 */
class ShelfReleaseReportService extends BaseService implements ShelfReleaseReportServiceInterface
{
    public function __construct(
        private readonly ShelfReleaseReportRepositoryInterface $reportRepository,
        private readonly ShelfSeasonRepositoryInterface $seasonRepository,
        private readonly ShelfSeasonWriter $seasonWriter,
        private readonly DataAccessManager $dataAccessManager,
        private readonly EnumParserService $enumParserService,
    ) {}

    public function getShelfReleaseReportList(array $data): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $paginator = $this->reportRepository->getShelfReleaseReportList(
            $data['pageNumber'] ?? 1,
            $data['pageSize'] ?? 10,
            $data['filters'] ?? [],
            $data['sorts'] ?? [],
        );

        return [
            'reports' => $paginator->getCollection()->map(fn (ShelfReleaseReport $report): array => $this->dataAccessManager->projectCurrentOutput([
                'id' => $report->id,
                'season_id' => $report->season_id,
                'title_id' => $report->season?->title_id,
                'title_name' => $report->season?->title?->name,
                'season_no' => $report->season?->season_no,
                'released_up_to' => $report->season?->released_up_to,
                'unit_count' => $report->season?->unit_count,
                'reported_up_to' => $report->reported_up_to,
                'reported_by' => $report->reported_by,
                'status' => $report->status,
                'is_pending' => in_array($report->status, [ShelfReportStatus::PENDING, ShelfReportStatus::PENDING->value], true),
                'handled_by' => $report->handled_by,
                'handled_at' => $report->handled_at,
                'created_at' => $report->created_at,
                'abilities' => $this->resolveShelfReleaseReportRowAbilities($report),
            ]))->values()->all(),
            'total' => $paginator->total(),
            'totalPageNumber' => $paginator->lastPage(),
        ];
    }

    public function getShelfReleaseReportFilterableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $filters = DataPipelineService::process('filters.shelf_release_report_list', $this->buildShelfReleaseReportFilterSortList('filters'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($filters);
    }

    public function getShelfReleaseReportSortableList(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $sorts = DataPipelineService::process('sorts.shelf_release_report_list', $this->buildShelfReleaseReportFilterSortList('sorts'));

        return $this->dataAccessManager->filterCurrentMetadataColumns($sorts);
    }

    public function getShelfReleaseReportFrontendConfig(): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        return $this->dataAccessManager->resolveCurrentFrontendConfig(null);
    }

    public function createShelfReleaseReport(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $data = $this->dataAccessManager->filterCurrentInput(null, $data);
        $season = $this->seasonRepository->findSeasonById((int) $data['season_id']) ?? throw ShelfException::seasonNotFound();
        $value = (int) $data['reported_up_to'];
        if ($value <= (int) $season->released_up_to) {
            throw ShelfException::reportNotHigher();
        }

        $userId = (int) auth()->id();
        if ($this->reportRepository->hasPendingReport((int) $season->id, $userId)) {
            return true;
        }

        $this->reportRepository->create([
            'season_id' => $season->id,
            'reported_up_to' => $value,
            'reported_by' => $userId,
            'status' => ShelfReportStatus::PENDING->value,
        ]);

        return true;
    }

    public function handleShelfReleaseReport(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $report = $this->reportRepository->findById((int) $data['id']) ?? throw ShelfException::reportNotFound();
        $this->dataAccessManager->authorizeCurrentRow($report);
        $data = $this->dataAccessManager->filterCurrentInput($report, $data);
        $accept = $data['action'] === 'accept';

        return DB::transaction(function () use ($report, $accept): bool {
            $locked = $this->reportRepository->findByIdForUpdate($report->id) ?? throw ShelfException::reportNotFound();
            if (!in_array($locked->status, [ShelfReportStatus::PENDING, ShelfReportStatus::PENDING->value], true)) {
                throw ShelfException::reportAlreadyHandled();
            }

            if ($accept) {
                $season = $this->seasonRepository->findSeasonByIdForUpdate($locked->season_id) ?? throw ShelfException::seasonNotFound();
                $value = (int) $locked->reported_up_to;
                $this->seasonWriter->raiseReleasedUpTo($season, $value, 'report');
                if ($season->unit_count !== null && $value > (int) $season->unit_count) {
                    $this->seasonRepository->updateSeason($season, ['unit_count' => $value]);
                }
                $this->seasonWriter->ensureUnits($season, max($value, (int) $season->unit_count), 'report');
            }

            $this->reportRepository->update($locked, [
                'status' => $accept ? ShelfReportStatus::ACCEPTED->value : ShelfReportStatus::REJECTED->value,
                'handled_by' => auth()->id(),
                'handled_at' => now(),
            ]);

            event(new HandleShelfReleaseReportEvent($locked));

            return true;
        });
    }

    /** Accept and reject are the two answers of the handle action, open while the report is pending. */
    private function resolveShelfReleaseReportRowAbilities(ShelfReleaseReport $report): array
    {
        $abilities = $this->dataAccessManager->resolveCurrentRowAbilities($report);
        $open = ($abilities['can_handle'] ?? false) && in_array($report->status, [ShelfReportStatus::PENDING, ShelfReportStatus::PENDING->value], true);
        $abilities['can_accept'] = $open;
        $abilities['can_reject'] = $open;

        return $abilities;
    }

    private function buildShelfReleaseReportFilterSortList(string $type): array
    {
        $baseList = [
            [
                'label' => __('shelf::filter_sort.status'),
                'value' => 'status',
                'type' => 'enum',
                'options' => $this->enumParserService->getEnumDictList(ShelfReportStatus::class)['value'],
                'show_in' => ['filters'],
            ],
            ['label' => __('shelf::filter_sort.reported_up_to'), 'value' => 'reported_up_to', 'type' => 'text', 'show_in' => ['sorts']],
            ['label' => __('shelf::filter_sort.created_at'), 'value' => 'created_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
            ['label' => __('shelf::filter_sort.handled_at'), 'value' => 'handled_at', 'type' => 'date', 'show_in' => ['filters', 'sorts']],
        ];

        $filtered = array_filter($baseList, fn ($item) => in_array($type, $item['show_in'], true));

        return array_values(array_map(fn ($item) => array_diff_key($item, ['show_in' => '']), $filtered));
    }
}
