<?php

namespace PluginPlatform\Shelf\Controllers;

use Illuminate\Http\JsonResponse;
use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Shelf\Interfaces\ShelfCalendarServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfDiscoverServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImportServiceInterface;
use PluginPlatform\Shelf\Requests\BatchMarkShelfTitlesRequest;
use PluginPlatform\Shelf\Requests\GetShelfCalendarRequest;
use PluginPlatform\Shelf\Requests\GetShelfDiscoverListRequest;
use PluginPlatform\Shelf\Requests\ImportShelfTitleRequest;
use PluginPlatform\Shelf\Requests\PreviewShelfTitleRequest;
use PluginPlatform\Shelf\Requests\SearchShelfProvidersRequest;

class ShelfDiscoverController extends BaseController
{
    public function __construct(
        private readonly ShelfDiscoverServiceInterface $discoverService,
        private readonly ShelfImportServiceInterface $importService,
        private readonly ShelfCalendarServiceInterface $calendarService,
    ) {}

    public function getShelfDiscoverList(GetShelfDiscoverListRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->discoverService->getShelfDiscoverList($request->all()));
    }

    public function searchShelfProviders(SearchShelfProvidersRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->discoverService->searchShelfProviders($request->all()));
    }

    public function getShelfProviderList(): JsonResponse
    {
        return $this->apiSuccess('', $this->discoverService->getShelfProviderList());
    }

    public function previewShelfTitle(PreviewShelfTitleRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->importService->previewShelfTitle($request->all()));
    }

    public function importShelfTitle(ImportShelfTitleRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->importService->importShelfTitle($request->all()));
    }

    public function batchMarkShelfTitles(BatchMarkShelfTitlesRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.batch_mark'), $this->importService->batchMarkShelfTitles($request->all()));
    }

    public function getShelfCalendar(GetShelfCalendarRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->calendarService->getShelfCalendar($request->all()));
    }
}
