<?php

namespace PluginPlatform\Shelf\Exceptions;

use PluginPlatform\Core\Enums\HttpCode;
use PluginPlatform\Core\Enums\StatusCode;
use PluginPlatform\Core\Exceptions\ApiException;
use Throwable;

class ShelfException extends ApiException
{
    public function __construct(
        string $message,
        StatusCode $statusCode = StatusCode::BAD_REQUEST,
        HttpCode $httpCode = HttpCode::BAD_REQUEST,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $httpCode, [], $previous);
    }

    public static function titleNotFound(): static
    {
        return new static(__('shelf::errors.title_not_found'));
    }

    public static function seasonNotFound(): static
    {
        return new static(__('shelf::errors.season_not_found'));
    }

    public static function unitNotFound(): static
    {
        return new static(__('shelf::errors.unit_not_found'));
    }

    public static function unitNotInRun(): static
    {
        return new static(__('shelf::errors.unit_not_in_run'));
    }

    public static function runNotFound(): static
    {
        return new static(__('shelf::errors.run_not_found'));
    }

    public static function recordNotFound(): static
    {
        return new static(__('shelf::errors.record_not_found'));
    }

    public static function personNotFound(): static
    {
        return new static(__('shelf::errors.person_not_found'));
    }

    public static function reportNotFound(): static
    {
        return new static(__('shelf::errors.report_not_found'));
    }

    public static function reportAlreadyHandled(): static
    {
        return new static(__('shelf::errors.report_already_handled'));
    }

    public static function valueMapNotFound(): static
    {
        return new static(__('shelf::errors.value_map_not_found'));
    }

    public static function imageNotFound(): static
    {
        return new static(__('shelf::errors.image_not_found'));
    }

    public static function releasedUpToCannotDecrease(): static
    {
        return new static(__('shelf::errors.released_up_to_cannot_decrease'));
    }

    public static function providerNotFound(string $provider): static
    {
        return new static(__('shelf::errors.provider_not_found', ['provider' => $provider]));
    }

    public static function providerNotConfigured(string $provider): static
    {
        return new static(__('shelf::errors.provider_not_configured', ['provider' => $provider]));
    }

    public static function providerCapabilityMissing(string $provider): static
    {
        return new static(__('shelf::errors.provider_capability_missing', ['provider' => $provider]));
    }

    public static function providerRequestFailed(string $provider, ?Throwable $previous = null): static
    {
        return new static(__('shelf::errors.provider_request_failed', ['provider' => $provider]), previous: $previous);
    }

    public static function providerTitleNotFound(string $provider): static
    {
        return new static(__('shelf::errors.provider_title_not_found', ['provider' => $provider]));
    }

    public static function mergeSameTitle(): static
    {
        return new static(__('shelf::errors.merge_same_title'));
    }

    public static function titleHasNoExternalIds(): static
    {
        return new static(__('shelf::errors.title_has_no_external_ids'));
    }

    public static function valueMapDictionaryInvalid(): static
    {
        return new static(__('shelf::errors.value_map_dictionary_invalid'));
    }

    public static function reportNotHigher(): static
    {
        return new static(__('shelf::errors.report_not_higher'));
    }
}
