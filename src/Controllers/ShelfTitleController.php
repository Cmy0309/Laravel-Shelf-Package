<?php

namespace PluginPlatform\Shelf\Controllers;

use Illuminate\Http\JsonResponse;
use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Core\Request\PageRequest;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleManagementServiceInterface;
use PluginPlatform\Shelf\Requests\CreateShelfTitleRequest;
use PluginPlatform\Shelf\Requests\DeleteShelfSeasonRequest;
use PluginPlatform\Shelf\Requests\EditShelfTitleRequest;
use PluginPlatform\Shelf\Requests\GetShelfTitleByIdRequest;
use PluginPlatform\Shelf\Requests\MergeShelfTitlesRequest;
use PluginPlatform\Shelf\Requests\SaveShelfSeasonRequest;
use PluginPlatform\Shelf\Requests\SetShelfPrimaryProviderRequest;
use PluginPlatform\Shelf\Requests\SetShelfReleasedUpToRequest;
use PluginPlatform\Shelf\Requests\SyncShelfTitleRequest;
use PluginPlatform\Shelf\Requests\UploadShelfTitleImageRequest;

class ShelfTitleController extends BaseController
{
    public function __construct(
        private readonly ShelfTitleManagementServiceInterface $titleService,
        private readonly ShelfSeasonServiceInterface $seasonService,
        private readonly ShelfSyncServiceInterface $syncService,
    ) {}

    public function getShelfTitleList(PageRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->titleService->getShelfTitleList($request->all()));
    }

    public function getShelfTitleListMetadata(): JsonResponse
    {
        return $this->apiSuccess('', [
            'filters' => $this->titleService->getShelfTitleFilterableList(),
            'sorts' => $this->titleService->getShelfTitleSortableList(),
            'data_access' => $this->titleService->getShelfTitleFrontendConfig(),
        ]);
    }

    public function getShelfTitleOptions(): JsonResponse
    {
        return $this->apiSuccess('', $this->titleService->getShelfTitleOptions());
    }

    public function getShelfTitleFrontendConfig(): JsonResponse
    {
        return $this->apiSuccess('', ['data_access' => $this->titleService->getShelfTitleFrontendConfig()]);
    }

    public function getShelfTitleById(GetShelfTitleByIdRequest $request): JsonResponse
    {
        $id = $request->input('id');

        return $this->apiSuccess('', [
            ...$this->titleService->getShelfTitleById($id),
            'data_access' => $this->titleService->getShelfTitleFrontendConfig($id),
        ]);
    }

    public function createShelfTitle(CreateShelfTitleRequest $request): JsonResponse
    {
        $title = $this->titleService->createShelfTitle($request->all());

        return $this->apiSuccess(__('shelf::success.create_title'), ['id' => $title->id]);
    }

    public function editShelfTitle(EditShelfTitleRequest $request): JsonResponse
    {
        $this->titleService->editShelfTitle($request->all());

        return $this->apiSuccess(__('shelf::success.edit_title'));
    }

    public function deleteShelfTitle(GetShelfTitleByIdRequest $request): JsonResponse
    {
        $this->titleService->deleteShelfTitle($request->input('id'));

        return $this->apiSuccess(__('shelf::success.delete_title'));
    }

    public function uploadShelfTitleImage(UploadShelfTitleImageRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.upload_image'), $this->titleService->uploadShelfTitleImage($request->all(), $request->file('file')));
    }

    public function saveShelfSeason(SaveShelfSeasonRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.save_season'), $this->seasonService->saveShelfSeason($request->all()));
    }

    public function deleteShelfSeason(DeleteShelfSeasonRequest $request): JsonResponse
    {
        $this->seasonService->deleteShelfSeason($request->all());

        return $this->apiSuccess(__('shelf::success.delete_season'));
    }

    public function setShelfReleasedUpTo(SetShelfReleasedUpToRequest $request): JsonResponse
    {
        $this->seasonService->setShelfReleasedUpTo($request->all());

        return $this->apiSuccess(__('shelf::success.save_season'));
    }

    public function syncShelfTitle(SyncShelfTitleRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.sync_title'), $this->syncService->syncShelfTitle($request->all()));
    }

    public function setShelfPrimaryProvider(SetShelfPrimaryProviderRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.set_primary_provider'), $this->syncService->setShelfPrimaryProvider($request->all()));
    }

    public function mergeShelfTitles(MergeShelfTitlesRequest $request): JsonResponse
    {
        $this->syncService->mergeShelfTitles($request->all());

        return $this->apiSuccess(__('shelf::success.merge_titles'));
    }
}
