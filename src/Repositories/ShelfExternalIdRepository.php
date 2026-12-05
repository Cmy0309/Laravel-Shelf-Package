<?php

namespace PluginPlatform\Shelf\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfExternalId;

class ShelfExternalIdRepository implements ShelfExternalIdRepositoryInterface
{
    public function find(string $targetType, string $provider, string $externalType, string $externalId): ?ShelfExternalId
    {
        return ShelfExternalId::query()
            ->where('target_type', $targetType)
            ->where('provider', $provider)
            ->where('external_type', $externalType)
            ->where('external_id', $externalId)
            ->first();
    }

    public function findTargetIds(string $targetType, array $refs): array
    {
        if ($refs === []) {
            return [];
        }

        $rows = ShelfExternalId::query()
            ->where('target_type', $targetType)
            ->where(function (Builder $query) use ($refs): void {
                foreach ($refs as $ref) {
                    $query->orWhere(fn (Builder $one) => $one
                        ->where('provider', $ref['provider'])
                        ->where('external_type', $ref['external_type'])
                        ->where('external_id', (string) $ref['external_id']));
                }
            })
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->provider.'|'.$row->external_type.'|'.$row->external_id] = (int) $row->target_id;
        }

        return $map;
    }

    public function getOfTarget(string $targetType, int $targetId): Collection
    {
        return ShelfExternalId::query()->where('target_type', $targetType)->where('target_id', $targetId)
            ->orderByDesc('is_primary')->orderBy('provider')->get();
    }

    public function upsert(string $targetType, int $targetId, string $provider, string $externalType, string $externalId, array $data = []): ShelfExternalId
    {
        $row = $this->find($targetType, $provider, $externalType, $externalId);
        if ($row === null) {
            return ShelfExternalId::create([
                ...$data,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'provider' => $provider,
                'external_type' => $externalType,
                'external_id' => $externalId,
            ]);
        }
        $row->updateOrFail([...$data, 'target_id' => $targetId]);

        return $row;
    }

    public function update(ShelfExternalId $externalId, array $data): bool
    {
        return $externalId->updateOrFail($data);
    }

    public function setPrimary(string $targetType, int $targetId, string $provider): void
    {
        ShelfExternalId::query()->where('target_type', $targetType)->where('target_id', $targetId)
            ->update(['is_primary' => false]);
        ShelfExternalId::query()->where('target_type', $targetType)->where('target_id', $targetId)
            ->where('provider', $provider)->limit(1)->update(['is_primary' => true]);
    }

    public function moveTarget(string $targetType, int $fromId, int $toId): void
    {
        ShelfExternalId::query()->where('target_type', $targetType)->where('target_id', $fromId)
            ->update(['target_id' => $toId, 'is_primary' => false]);
    }
}
