<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Requests\BatchMarkShelfTitlesRequest;
use PluginPlatform\Shelf\Requests\ImportShelfTitleRequest;
use PluginPlatform\Shelf\Requests\PreviewShelfTitleRequest;

/** The external id becomes part of a provider's URL path, so it may not carry path or query characters. */
class ShelfTitleRefRequestTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app('translator')->addNamespace('shelf', dirname(__DIR__, 3).'/lang');
    }

    /** @return array<string, array{class-string, string}> */
    public static function requests(): array
    {
        return [
            'import' => [ImportShelfTitleRequest::class, 'refs.*.external_id'],
            'preview' => [PreviewShelfTitleRequest::class, 'refs.*.external_id'],
            'batch mark' => [BatchMarkShelfTitlesRequest::class, 'items.*.refs.*.external_id'],
        ];
    }

    #[DataProvider('requests')]
    public function test_external_id_accepts_provider_ids_and_refuses_url_characters(string $request, string $attribute): void
    {
        $request = new $request;
        $errors = function (string $externalId) use ($request, $attribute): array {
            $data = [];
            data_set($data, str_replace('*', '0', $attribute), $externalId);

            return Validator::make($data, [$attribute => $request->baseRules()[$attribute]], $request->messages())->errors()->all();
        };

        foreach (['438631', 'tt1160419'] as $externalId) {
            $this->assertSame([], $errors($externalId), $externalId);
        }
        foreach (['1/../../person/2', '1?append_to_response=images', '1#x', '..', '1%2F2', "1\n"] as $externalId) {
            $this->assertCount(1, $errors($externalId), $externalId);
            $this->assertStringEndsWith('external id may only contain letters, numbers, dashes and underscores.', $errors($externalId)[0]);
        }
    }
}
