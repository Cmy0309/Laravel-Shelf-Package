<?php

namespace PluginPlatform\Shelf\Controllers;

use Illuminate\Http\JsonResponse;
use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Shelf\Interfaces\ShelfPersonServiceInterface;
use PluginPlatform\Shelf\Requests\EditShelfPersonRequest;
use PluginPlatform\Shelf\Requests\GetShelfPersonByIdRequest;
use PluginPlatform\Shelf\Requests\UploadShelfPersonImageRequest;

class ShelfPersonController extends BaseController
{
    public function __construct(
        private readonly ShelfPersonServiceInterface $personService,
    ) {}

    public function getShelfPersonById(GetShelfPersonByIdRequest $request): JsonResponse
    {
        return $this->apiSuccess('', $this->personService->getShelfPersonById($request->input('id')));
    }

    public function editShelfPerson(EditShelfPersonRequest $request): JsonResponse
    {
        $this->personService->editShelfPerson($request->all());

        return $this->apiSuccess(__('shelf::success.edit_person'));
    }

    public function uploadShelfPersonImage(UploadShelfPersonImageRequest $request): JsonResponse
    {
        return $this->apiSuccess(__('shelf::success.upload_image'), $this->personService->uploadShelfPersonImage($request->all(), $request->file('file')));
    }
}
