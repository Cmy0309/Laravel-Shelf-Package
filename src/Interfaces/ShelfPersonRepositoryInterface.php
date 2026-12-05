<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfPerson;

interface ShelfPersonRepositoryInterface
{
    public function findById(int|string $id): ?ShelfPerson;

    public function create(array $data): ShelfPerson;

    public function update(ShelfPerson $person, array $data): bool;

    /** @return Collection<int, ShelfCredit> credits of a person with their titles */
    public function getCreditsOfPerson(ShelfPerson $person): Collection;

    /** Replaces the credits of a title (season null) that came from a sync. */
    public function replaceTitleCredits(int $titleId, array $credits): void;

    public function moveCredits(int $fromTitleId, int $toTitleId): void;
}
