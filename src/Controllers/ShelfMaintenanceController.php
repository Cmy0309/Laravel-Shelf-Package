<?php

namespace PluginPlatform\Shelf\Controllers;

use Illuminate\Http\JsonResponse;
use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Core\Request\PageRequest;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapServiceInterface;
use PluginPlatform\Shelf\Requests\CreateShelfReleaseReportRequest;
use PluginPlatform\Shelf\Requests\EditShelfValueMapRequest;
use PluginPlatform\Shelf\Requests\HandleShelfReleaseReportRequest;

/** Catalogue upkeep pages: release reports, value maps and the sync history. */
class ShelfMaintenanceController extends BaseController
{
    public function __construct(
        private readonly ShelfReleaseReportServiceInterface $reportService,
        private readonly ShelfValueMapServiceInterface $valueMapService,
        private readonly ShelfSyncRunServiceInterface $syncRunService,
    ) {}

    public function getShelfReleaseReportList(PageRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->reportService->getShelfReleaseReportList($request->all()));
    }

    public function getShelfReleaseReportListMetadata(): JsonResponse
    {
        return $this->apiSuccess('', [
            'filters' => $this->reportService->getShelfReleaseReportFilterableList(),
            'sorts' => $this->reportService->getShelfReleaseReportSortableList(),
            'data_access' => $this->reportService->getShelfReleaseReportFrontendConfig(),
        ]);
    }

    public function createShelfReleaseReport(CreateShelfReleaseReportRequest $request): JsonResponse
    {
        $this->reportService->createShelfReleaseReport($request->all());

        return $this->apiSuccess(__('shelf::success.create_release_report'));
    }

    public function handleShelfReleaseReport(HandleShelfReleaseReportRequest $request): JsonResponse
    {
        $this->reportService->handleShelfReleaseReport($request->all());

        return $this->apiSuccess(__('shelf::success.handle_release_report'));
    }

    public function getShelfValueMapList(PageRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->valueMapService->getShelfValueMapList($request->all()));
    }

    public function getShelfValueMapListMetadata(): JsonResponse
    {
        return $this->apiSuccess('', [
            'filters' => $this->valueMapService->getShelfValueMapFilterableList(),
            'sorts' => $this->valueMapService->getShelfValueMapSortableList(),
            'data_access' => $this->valueMapService->getShelfValueMapFrontendConfig(),
            'options' => $this->valueMapService->getShelfValueMapOptions(),
        ]);
    }

    public function editShelfValueMap(EditShelfValueMapRequest $request): JsonResponse
    {
        $this->valueMapService->editShelfValueMap($request->all());

        return $this->apiSuccess(__('shelf::success.edit_value_map'));
    }

    public function getShelfSyncRunList(PageRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->syncRunService->getShelfSyncRunList($request->all()));
    }

    public function getShelfSyncRunListMetadata(): JsonResponse
    {
        return $this->apiSuccess('', [
            'filters' => $this->syncRunService->getShelfSyncRunFilterableList(),
            'sorts' => $this->syncRunService->getShelfSyncRunSortableList(),
            'data_access' => $this->syncRunService->getShelfSyncRunFrontendConfig(),
        ]);
    }
}
