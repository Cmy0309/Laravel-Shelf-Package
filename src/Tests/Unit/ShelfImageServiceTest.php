<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\FileStorage\Contracts\UploadFileServiceContract;
use PluginPlatform\Core\Mechanisms\FileStorage\Models\Media;
use PluginPlatform\Core\Mechanisms\FileStorage\Services\StorageService;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Catalog\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Catalog\Data\ImageData;
use PluginPlatform\Shelf\Catalog\ProviderHttpClient;
use PluginPlatform\Shelf\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Services\ShelfImageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShelfImageServiceTest extends BaseTestCase
{
    private ShelfImageRepositoryInterface&MockObject $imageRepository;

    private UploadFileServiceContract&MockObject $uploadFileService;

    private StorageService&MockObject $storageService;

    private ProviderHttpClient&MockObject $httpClient;

    private ShelfImageService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->imageRepository = $this->createMock(ShelfImageRepositoryInterface::class);
        $this->uploadFileService = $this->createMock(UploadFileServiceContract::class);
        $this->storageService = $this->createMock(StorageService::class);
        $this->httpClient = $this->createMock(ProviderHttpClient::class);
        $provider = $this->createStub(ShelfProviderContract::class);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('imageUrl')->willReturnCallback(fn (string $path, string $kind): string => 'https://image.tmdb.org/t/p/w500'.$path);

        $this->service = new ShelfImageService(
            $this->imageRepository,
            new ShelfProviderRegistry([$provider]),
            $this->uploadFileService,
            $this->storageService,
            $this->httpClient,
        );
    }

    public function test_get_image_urls_prefers_an_uploaded_image_over_a_provider_one(): void
    {
        $this->imageRepository->expects($this->once())->method('getImagesOfTargets')->with('title', [9], ['poster'])->willReturn(new Collection([
            $this->image(['id' => 1, 'kind' => 'poster', 'source' => 'provider', 'provider' => 'tmdb', 'provider_path' => '/a.jpg', 'is_primary' => true]),
            $this->image(['id' => 2, 'kind' => 'poster', 'source' => 'uploaded', 'media_id' => 30, 'is_primary' => false]),
        ]));
        $this->storageService->expects($this->once())->method('generatePreviewUrl')
            ->with(30, null, ShelfImageService::PREVIEW_ROUTE, 240)->willReturn('https://app/preview/30');

        $this->assertSame([9 => ['poster' => 'https://app/preview/30']], $this->service->getImageUrls('title', [9], ['poster']));
    }

    public function test_get_image_urls_builds_provider_urls_and_skips_unknown_providers(): void
    {
        $this->imageRepository->method('getImagesOfTargets')->willReturn(new Collection([
            $this->image(['id' => 1, 'kind' => 'poster', 'source' => 'provider', 'provider' => 'tmdb', 'provider_path' => '/a.jpg']),
            $this->image(['id' => 2, 'kind' => 'backdrop', 'source' => 'provider', 'provider' => 'gone', 'provider_path' => '/b.jpg']),
            $this->image(['id' => 3, 'kind' => 'banner', 'source' => 'provider', 'provider' => 'gone', 'provider_path' => 'https://cdn/c.jpg']),
        ]));
        $this->storageService->expects($this->never())->method('generatePreviewUrl');

        $this->assertSame(
            [9 => ['poster' => 'https://image.tmdb.org/t/p/w500/a.jpg', 'banner' => 'https://cdn/c.jpg']],
            $this->service->getImageUrls('title', [9]),
        );
    }

    public function test_upload_image_stores_a_protected_media_and_makes_it_primary(): void
    {
        $file = UploadedFile::fake()->image('poster.jpg');
        $created = $this->image(['id' => 5, 'kind' => 'poster', 'source' => 'uploaded', 'media_id' => 31]);
        $this->uploadFileService->expects($this->once())->method('upload')
            ->with($file, ['is_protected' => true, 'mediable_id' => 9, 'mediable_type' => 'shelf_title'])
            ->willReturn((new Media)->forceFill(['id' => 31]));
        $this->imageRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['source'] === 'uploaded' && $data['media_id'] === 31 && $data['is_primary'] === true))
            ->willReturn($created);
        $this->imageRepository->expects($this->once())->method('clearPrimary')->with('title', 9, 'poster', 5);

        $this->assertSame($created, $this->service->uploadImage('title', 9, 'poster', $file));
    }

    public function test_attach_provider_image_creates_a_missing_image_and_makes_it_primary(): void
    {
        $created = $this->image(['id' => 6, 'kind' => 'poster', 'source' => 'provider', 'is_primary' => false]);
        $this->imageRepository->method('findProviderImage')->with('title', 9, 'poster', 'tmdb', '/a.jpg')->willReturn(null);
        $this->imageRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['provider'] === 'tmdb' && $data['provider_path'] === '/a.jpg' && $data['source'] === 'provider'))
            ->willReturn($created);
        $this->imageRepository->expects($this->once())->method('clearPrimary')->with('title', 9, 'poster', 6);
        $this->imageRepository->expects($this->once())->method('update')->with($created, ['is_primary' => true])->willReturn(true);

        $this->assertSame($created, $this->service->attachProviderImage('title', 9, 'tmdb', new ImageData('poster', '/a.jpg')));
    }

    public function test_attach_provider_image_reuses_an_existing_primary_image(): void
    {
        $existing = $this->image(['id' => 6, 'kind' => 'poster', 'source' => 'provider', 'is_primary' => true]);
        $this->imageRepository->method('findProviderImage')->willReturn($existing);
        $this->imageRepository->expects($this->never())->method('create');
        $this->imageRepository->expects($this->never())->method('update');

        $this->assertSame($existing, $this->service->attachProviderImage('title', 9, 'tmdb', new ImageData('poster', '/a.jpg')));
    }

    public function test_cache_images_stores_downloaded_provider_images_as_media(): void
    {
        $image = $this->image(['id' => 7, 'target_id' => 9, 'kind' => 'poster', 'source' => 'provider', 'provider' => 'tmdb', 'provider_path' => '/a.png']);
        $failed = $this->image(['id' => 8, 'target_id' => 9, 'kind' => 'backdrop', 'source' => 'provider', 'provider' => 'tmdb', 'provider_path' => '/b.jpg']);
        $this->imageRepository->method('getUncachedProviderImages')->with('title', [9])->willReturn(new Collection([$image, $failed]));
        $this->httpClient->method('download')->willReturnCallback(fn (string $url): ?string => str_ends_with($url, '/a.png') ? 'png-bytes' : null);
        $this->uploadFileService->expects($this->once())->method('upload')
            ->with(
                $this->callback(fn (UploadedFile $file): bool => $file->getClientOriginalName() === 'poster-9.png'),
                ['is_protected' => true, 'mediable_id' => 9, 'mediable_type' => 'shelf_title'],
            )
            ->willReturn((new Media)->forceFill(['id' => 40]));
        $this->imageRepository->expects($this->once())->method('update')->with($image, ['source' => 'cached', 'media_id' => 40])->willReturn(true);

        $this->assertSame(1, $this->service->cacheImages('title', [9]), 'an image that could not be downloaded is skipped');
    }

    public function test_preview_shelf_image_streams_a_known_media(): void
    {
        $response = new BinaryFileResponse(__FILE__);
        $this->imageRepository->method('findByMediaId')->with(30)->willReturn($this->image(['id' => 2, 'media_id' => 30]));
        $this->storageService->expects($this->once())->method('streamLocalFile')->with(30)->willReturn($response);

        $this->assertSame($response, $this->service->previewShelfImage(30));
    }

    public function test_preview_shelf_image_rejects_a_media_that_is_not_a_shelf_image(): void
    {
        $this->imageRepository->method('findByMediaId')->willReturn(null);
        $this->storageService->expects($this->never())->method('streamLocalFile');

        $this->expectException(ShelfException::class);

        $this->service->previewShelfImage(30);
    }

    private function image(array $attributes): ShelfImage
    {
        return (new ShelfImage)->forceFill([
            'target_type' => 'title',
            'target_id' => 9,
            'media_id' => null,
            'provider' => null,
            'provider_path' => null,
            'is_primary' => false,
            ...$attributes,
        ]);
    }
}
