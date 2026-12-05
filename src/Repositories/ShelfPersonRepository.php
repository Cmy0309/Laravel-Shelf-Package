<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfPerson;

class ShelfPersonRepository implements ShelfPersonRepositoryInterface
{
    public function findById(int|string $id): ?ShelfPerson
    {
        return ShelfPerson::find($id);
    }

    public function create(array $data): ShelfPerson
    {
        return ShelfPerson::create($data);
    }

    public function update(ShelfPerson $person, array $data): bool
    {
        return $person->updateOrFail($data);
    }

    public function getCreditsOfPerson(ShelfPerson $person): Collection
    {
        return ShelfCredit::query()
            ->with('title')
            ->where('person_id', $person->id)
            ->whereHas('title')
            ->orderByDesc('id')
            ->get();
    }

    public function replaceTitleCredits(int $titleId, array $credits): void
    {
        ShelfCredit::query()->where('title_id', $titleId)->whereNull('season_id')->delete();
        foreach (array_values($credits) as $index => $credit) {
            ShelfCredit::create([
                'title_id' => $titleId,
                'season_id' => null,
                'person_id' => $credit['person_id'],
                'role' => $credit['role'],
                'character_name' => $credit['character_name'] ?? null,
                'sort' => $credit['sort'] ?? $index,
            ]);
        }
    }

    public function moveCredits(int $fromTitleId, int $toTitleId): void
    {
        $existing = ShelfCredit::query()->where('title_id', $toTitleId)->get()
            ->map(fn (ShelfCredit $credit): string => $credit->person_id.'|'.$credit->role)->all();
        foreach (ShelfCredit::query()->where('title_id', $fromTitleId)->get() as $credit) {
            if (in_array($credit->person_id.'|'.$credit->role, $existing, true)) {
                $credit->deleteOrFail();

                continue;
            }
            $credit->updateOrFail(['title_id' => $toTitleId, 'season_id' => null]);
        }
    }
}
