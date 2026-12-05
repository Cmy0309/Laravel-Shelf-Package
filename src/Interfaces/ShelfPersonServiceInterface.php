<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Http\UploadedFile;

interface ShelfPersonServiceInterface
{
    public function getShelfPersonById(string|int|null $id): array;

    public function editShelfPerson(array $data): bool;

    public function uploadShelfPersonImage(array $data, UploadedFile $file): array;
}
