<?php

namespace PluginPlatform\Shelf\Services\Internal;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PluginPlatform\Core\Mechanisms\Secrets\Contracts\SecretConfigContract;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use Throwable;

/**
 * HTTP access for providers: one timeout (secret shelf.provider.timeout), a retry on connection errors, a JSON
 * answer, and an optional cache so browsing discover pages does not repeat the same request.
 */
final class ProviderHttpClient
{
    public function __construct(private readonly SecretConfigContract $secrets) {}

    /**
     * @param  array<string, string>  $headers
     * @return array<mixed>
     */
    public function getJson(string $provider, string $url, array $query = [], array $headers = [], int $cacheMinutes = 0): array
    {
        $fetch = fn (): array => $this->send($provider, fn (PendingRequest $request) => $request->withHeaders($headers)->get($url, $query));

        if ($cacheMinutes <= 0) {
            return $fetch();
        }

        return Cache::remember('shelf:http:'.sha1($url.'?'.http_build_query($query).json_encode($headers)), now()->addMinutes($cacheMinutes), $fetch);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<mixed>
     */
    public function postJson(string $provider, string $url, array $body, array $headers = [], int $cacheMinutes = 0): array
    {
        $fetch = fn (): array => $this->send($provider, fn (PendingRequest $request) => $request->withHeaders($headers)->post($url, $body));

        if ($cacheMinutes <= 0) {
            return $fetch();
        }

        return Cache::remember('shelf:http:'.sha1($url.json_encode($body)), now()->addMinutes($cacheMinutes), $fetch);
    }

    /** Raw bytes of an image, or null when it cannot be downloaded. */
    public function download(string $url): ?string
    {
        try {
            $response = Http::timeout($this->timeout())->retry(2, 300, throw: false)->get($url);

            return $response->successful() ? $response->body() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @param callable(PendingRequest): Response $call */
    private function send(string $provider, callable $call): array
    {
        try {
            $response = $call(Http::timeout($this->timeout())->retry(2, 300, throw: false)->acceptJson()->withUserAgent('PluginPlatformShelf/1.0'));
        } catch (Throwable $exception) {
            throw ShelfException::providerRequestFailed($provider, $exception);
        }

        if ($response->status() === 404) {
            throw ShelfException::providerTitleNotFound($provider);
        }

        if (!$response->successful()) {
            throw ShelfException::providerRequestFailed($provider);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function timeout(): int
    {
        return max(3, (int) $this->secrets->getSecretValueByKey('shelf.provider.timeout', 15));
    }
}
