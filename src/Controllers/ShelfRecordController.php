<?php

namespace PluginPlatform\Shelf\Controllers;

use Illuminate\Http\JsonResponse;
use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Shelf\Interfaces\ShelfRecordServiceInterface;
use PluginPlatform\Shelf\Requests\GetShelfRecordListRequest;
use PluginPlatform\Shelf\Requests\MarkShelfUnitsUpToRequest;
use PluginPlatform\Shelf\Requests\SaveShelfUnitPositionRequest;
use PluginPlatform\Shelf\Requests\SaveShelfUserTitleRequest;
use PluginPlatform\Shelf\Requests\ShelfRunRequest;
use PluginPlatform\Shelf\Requests\ShelfTitleRecordRequest;
use PluginPlatform\Shelf\Requests\StartShelfRunRequest;
use PluginPlatform\Shelf\Requests\ToggleShelfUnitRequest;
use PluginPlatform\Shelf\Requests\UpdateShelfRunRequest;

class ShelfRecordController extends BaseController
{
    public function __construct(
        private readonly ShelfRecordServiceInterface $recordService,
    ) {}

    public function getShelfRecordList(GetShelfRecordListRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->getShelfRecordList($request->all()));
    }

    /** Also the data of the Shelf/ShelfContinueWidget dashboard widget (config/_widgets.php). */
    public function getShelfRecordListMetadata(): JsonResponse
    {
        return $this->apiSuccess('', [
            'filters' => $this->recordService->getShelfRecordFilterableList(),
            'sorts' => $this->recordService->getShelfRecordSortableList(),
            'data_access' => $this->recordService->getShelfRecordFrontendConfig(),
        ]);
    }

    public function getShelfHomeSummary(): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->getShelfHomeSummary());
    }

    public function saveShelfUserTitle(SaveShelfUserTitleRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.save_record'), $this->recordService->saveShelfUserTitle($request->all()));
    }

    public function removeShelfUserTitle(ShelfTitleRecordRequest $request): JsonResponse
    {
        $this->recordService->removeShelfUserTitle($request->all());

        return $this->apiSuccess(__('shelf::success.remove_record'));
    }

    public function markShelfTitleWatched(ShelfTitleRecordRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.mark_watched'), $this->recordService->markShelfTitleWatched($request->all()));
    }

    public function plusOneShelfRun(ShelfTitleRecordRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->plusOneShelfRun($request->all()));
    }

    public function startShelfRun(StartShelfRunRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.start_run'), $this->recordService->startShelfRun($request->all()));
    }

    public function setShelfCurrentRun(ShelfRunRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->setShelfCurrentRun($request->all()));
    }

    public function updateShelfRun(UpdateShelfRunRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.save_record'), $this->recordService->updateShelfRun($request->all()));
    }

    public function deleteShelfRun(ShelfRunRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.delete_run'), $this->recordService->deleteShelfRun($request->all()));
    }

    public function toggleShelfUnit(ToggleShelfUnitRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->toggleShelfUnit($request->all()));
    }

    public function markShelfUnitsUpTo(MarkShelfUnitsUpToRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->markShelfUnitsUpTo($request->all()));
    }

    public function saveShelfUnitPosition(SaveShelfUnitPositionRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->recordService->saveShelfUnitPosition($request->all()));
    }
}
