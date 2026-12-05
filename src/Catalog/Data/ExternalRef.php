<?php

namespace PluginPlatform\Shelf\Catalog\Data;

/** A record on a provider: provider name ('tmdb'), its type ('tv', 'movie', 'subject', 'person') and id. */
final readonly class ExternalRef
{
    public function __construct(
        public string $provider,
        public string $externalType,
        public string $externalId,
        public ?string $url = null,
    ) {}

    public function key(): string
    {
        return $this->provider.'|'.$this->externalType.'|'.$this->externalId;
    }

    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'external_type' => $this->externalType,
            'external_id' => $this->externalId,
            'url' => $this->url,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self((string) $data['provider'], (string) $data['external_type'], (string) $data['external_id'], $data['url'] ?? null);
    }
}
