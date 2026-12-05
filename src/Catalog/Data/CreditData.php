<?php

namespace PluginPlatform\Shelf\Catalog\Data;

/** A person in a title; role is the provider's raw role, mapped to shelf_credit_role through value maps. */
final readonly class CreditData
{
    public function __construct(
        public PersonData $person,
        public string $role,
        public ?string $characterName = null,
        public int $sort = 0,
    ) {}
}
