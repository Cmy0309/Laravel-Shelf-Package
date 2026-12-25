<?php

namespace PluginPlatform\Shelf\Tests\Unit;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\MockObject\MockObject;
use PluginPlatform\Core\Mechanisms\FileStorage\Contracts\UploadFileServiceContract;
use PluginPlatform\Core\Mechanisms\FileStorage\Models\Media;
use PluginPlatform\Core\Mechanisms\FileStorage\Services\StorageService;
use PluginPlatform\Core\Mechanisms\FileStorage\Services\TemporaryFileService;
use PluginPlatform\Core\Mechanisms\Secrets\Contracts\SecretConfigContract;
use PluginPlatform\Core\Tests\BaseTestCase;
use PluginPlatform\Shelf\Contracts\ShelfProviderContract;
use PluginPlatform\Shelf\Controllers\ShelfImageController;
use PluginPlatform\Shelf\DTO\ImageData;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Requests\PreviewShelfImageRequest;
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;
use PluginPlatform\Shelf\Services\ShelfImageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShelfImageServiceTest extends BaseTestCase
{
    private ShelfImageRepositoryInterface&MockObject $imageRepository;

    private UploadFileServiceContract&MockObject $uploadFileService;

    private StorageService&MockObject $storageService;

    private ShelfImageService $service;

    private string $temporaryRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->imageRepository = $this->createMock(ShelfImageRepositoryInterface::class);
        $this->uploadFileService = $this->createMock(UploadFileServiceContract::class);
        $this->storageService = $this->createMock(StorageService::class);
        $this->temporaryRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'shelf-image-test-'.bin2hex(random_bytes(4));
        $provider = $this->createStub(ShelfProviderContract::class);
        $provider->method('name')->willReturn('tmdb');
        $provider->method('imageUrl')->willReturnCallback(fn (string $path, string $kind): string => 'https://image.tmdb.org/t/p/w500'.$path);

        $this->service = new ShelfImageService(
            $this->imageRepository,
            new ShelfProviderRegistry([$provider]),
            $this->uploadFileService,
            $this->storageService,
            // ProviderHttpClient is final: a real instance, with its downloads answered by Http::fake().
            new ProviderHttpClient($this->createStub(SecretConfigContract::class)),
            new TemporaryFileService($this->temporaryRoot),
        );
    }

    protected function tearDown(): void
    {
        (new TemporaryFileService($this->temporaryRoot))->prune(new \DateTimeImmutable('+1 minute'));
        @rmdir($this->temporaryRoot);

        parent::tearDown();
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
            ->with($this->callback(fn (array $data): bool => $data['source'] === 'uploaded' && $data['media_id'] === 31 && $data['is_primary'] === true
                && $data['title_id'] === 9 && $data['person_id'] === null))
            ->willReturn($created);
        $this->imageRepository->expects($this->once())->method('clearPrimary')->with('title', 9, 'poster', 5);

        $this->assertSame($created, $this->service->uploadImage('title', 9, 'poster', $file));
    }

    public function test_upload_image_of_a_person_links_the_person_as_owner(): void
    {
        $file = UploadedFile::fake()->image('avatar.jpg');
        $created = $this->image(['id' => 5, 'kind' => 'avatar', 'source' => 'uploaded', 'media_id' => 32]);
        $this->uploadFileService->method('upload')->willReturn((new Media)->forceFill(['id' => 32]));
        $this->imageRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['person_id'] === 4 && $data['title_id'] === null && $data['media_id'] === 32))
            ->willReturn($created);

        $this->assertSame($created, $this->service->uploadImage('person', 4, 'avatar', $file));
    }

    public function test_attach_provider_image_creates_a_missing_image_and_makes_it_primary(): void
    {
        $created = $this->image(['id' => 6, 'kind' => 'poster', 'source' => 'provider', 'is_primary' => false]);
        $this->imageRepository->method('findProviderImage')->with('title', 9, 'poster', 'tmdb', '/a.jpg')->willReturn(null);
        $this->imageRepository->expects($this->once())->method('create')
            ->with($this->callback(fn (array $data): bool => $data['provider'] === 'tmdb' && $data['provider_path'] === '/a.jpg' && $data['source'] === 'provider'
                && $data['title_id'] === 9 && $data['person_id'] === null))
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
        Sleep::fake();
        Http::fake([
            'https://image.tmdb.org/t/p/w500/a.png' => Http::response('png-bytes'),
            '*' => Http::response('', 404),
        ]);
        $uploadedPath = null;
        $this->uploadFileService->expects($this->once())->method('upload')
            ->with(
                $this->callback(fn (UploadedFile $file): bool => $file->getClientOriginalName() === 'poster-9.png'),
                ['is_protected' => true, 'mediable_id' => 9, 'mediable_type' => 'shelf_title'],
            )
            ->willReturnCallback(function (UploadedFile $file) use (&$uploadedPath): Media {
                $uploadedPath = $file->getPathname();
                $this->assertSame('png-bytes', file_get_contents($uploadedPath));

                return (new Media)->forceFill(['id' => 40]);
            });
        $this->imageRepository->expects($this->once())->method('update')->with($image, ['source' => 'cached', 'media_id' => 40])->willReturn(true);

        $this->assertSame(1, $this->service->cacheImages('title', [9]), 'an image that could not be downloaded is skipped');
        $this->assertStringStartsWith($this->temporaryRoot, (string) $uploadedPath, 'the download is a Core temporary file');
        $this->assertFileDoesNotExist((string) $uploadedPath, 'the temporary file is deleted after the upload');
    }

    public function test_preview_shelf_image_streams_a_known_media(): void
    {
        $response = new BinaryFileResponse(__FILE__);
        $this->imageRepository->method('findByMediaId')->with(30)->willReturn($this->image(['id' => 2, 'media_id' => 30]));
        $this->storageService->expects($this->once())->method('streamLocalFile')->with(30)->willReturn($response);

        $this->assertSame($response, $this->service->previewShelfImage(30));
    }

    public function test_preview_shelf_image_streams_an_image_on_a_cloud_disk(): void
    {
        $response = new StreamedResponse;
        $this->imageRepository->method('findByMediaId')->with(30)->willReturn($this->image(['id' => 2, 'media_id' => 30]));
        $this->storageService->expects($this->once())->method('streamLocalFile')->with(30)->willReturn($response);
        $request = new PreviewShelfImageRequest;
        $request->initialize(['id' => 30]);

        $this->assertSame($response, (new ShelfImageController($this->service))->previewShelfImage($request));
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
