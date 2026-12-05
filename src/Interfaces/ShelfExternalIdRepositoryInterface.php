<?php

namespace PluginPlatform\Shelf\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use PluginPlatform\Shelf\Models\ShelfExternalId;

interface ShelfExternalIdRepositoryInterface
{
    public function find(string $targetType, string $provider, string $externalType, string $externalId): ?ShelfExternalId;

    /**
     * Local target ids of many provider references at once.
     *
     * @param  list<array{provider: string, external_type: string, external_id: string}>  $refs
     * @return array<string, int> "provider|type|id" => target id
     */
    public function findTargetIds(string $targetType, array $refs): array;

    /** @return Collection<int, ShelfExternalId> */
    public function getOfTarget(string $targetType, int $targetId): Collection;

    public function upsert(string $targetType, int $targetId, string $provider, string $externalType, string $externalId, array $data = []): ShelfExternalId;

    public function update(ShelfExternalId $externalId, array $data): bool;

    public function setPrimary(string $targetType, int $targetId, string $provider): void;

    public function moveTarget(string $targetType, int $fromId, int $toId): void;
}
