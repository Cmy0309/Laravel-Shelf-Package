<?php

/*
 * Provider credentials. Read them with SecretConfigContract::getSecretValueByKey('shelf.*'), never with env().
 * TMDB: the "API Read Access Token" (v4 bearer token) of a free, non-commercial TMDB account.
 * Bangumi, AniList and TVmaze need no key.
 */
return [
    [
        'key' => 'shelf.tmdb.api_token',
        'value' => env('SHELF_TMDB_API_TOKEN'),
        'type' => 'string',
        'required' => false,
        'allow_env_fallback' => true,
        'sensitive' => true,
        'input_type' => 'password',
    ],
    [
        'key' => 'shelf.provider.timeout',
        'value' => env('SHELF_PROVIDER_TIMEOUT', 15),
        'type' => 'integer',
        'required' => false,
        'allow_env_fallback' => true,
        'sensitive' => false,
        'input_type' => 'number',
    ],
];
