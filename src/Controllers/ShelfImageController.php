<?php

namespace PluginPlatform\Shelf\Controllers;

use PluginPlatform\Core\Controllers\BaseController;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Requests\PreviewShelfImageRequest;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The temporary signed image URL (routes/public.php): the signature is the authorization. */
class ShelfImageController extends BaseController
{
    public function __construct(
        private readonly ShelfImageServiceInterface $imageService,
    ) {}

    public function previewShelfImage(PreviewShelfImageRequest $request): BinaryFileResponse|StreamedResponse
    {
        return $this->imageService->previewShelfImage((int) $request->input('id'));
    }
}
