<?php

namespace PluginPlatform\Shelf\Mechanisms\Catalog;

use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Exceptions\ShelfException;

/**
 * Every title data provider, collected from the container tag 'shelf.providers' (like NotificationChannelRegistry).
 * Adding a provider is one class plus one tag in ShelfServiceProvider.
 */
class ShelfProviderRegistry
{
    /** @var array<string, ShelfProviderContract> */
    private array $providers = [];

    /** @param iterable<ShelfProviderContract> $providers */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $this->providers[$provider->name()] = $provider;
        }
    }

    public function has(string $name): bool
    {
        return isset($this->providers[$name]);
    }

    public function get(string $name): ShelfProviderContract
    {
        return $this->providers[$name] ?? throw ShelfException::providerNotFound($name);
    }

    /**
     * A provider that has a capability and is configured.
     *
     * @template T of object
     *
     * @param  class-string<T>  $capability
     * @return T&ShelfProviderContract
     */
    public function require(string $name, string $capability): object
    {
        $provider = $this->get($name);
        if (!$provider instanceof $capability) {
            throw ShelfException::providerCapabilityMissing($name);
        }
        if (!$provider->isConfigured()) {
            throw ShelfException::providerNotConfigured($name);
        }

        return $provider;
    }

    /** @return array<string, ShelfProviderContract> */
    public function all(): array
    {
        return $this->providers;
    }

    /**
     * Configured providers with a capability, in the given order first (names not registered are skipped).
     *
     * @template T of object
     *
     * @param  class-string<T>  $capability
     * @param  list<string>  $order
     * @return array<string, T&ShelfProviderContract>
     */
    public function withCapability(string $capability, array $order = []): array
    {
        $names = array_values(array_unique([...$order, ...array_keys($this->providers)]));
        $result = [];
        foreach ($names as $name) {
            $provider = $this->providers[$name] ?? null;
            if ($provider instanceof $capability && $provider->isConfigured()) {
                $result[$name] = $provider;
            }
        }

        return $result;
    }

    /** @return list<array{name: string, label: string, configured: bool, attribution: array}> */
    public function describe(): array
    {
        return array_values(array_map(fn (ShelfProviderContract $provider): array => [
            'name' => $provider->name(),
            'label' => $provider->label(),
            'configured' => $provider->isConfigured(),
            'attribution' => $provider->attribution(),
        ], $this->providers));
    }
}
