<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PluginPlatform\Core\Mechanisms\FileStorage\Contracts\TemporaryFileServiceContract;
use PluginPlatform\Core\Mechanisms\FileStorage\Contracts\UploadFileServiceContract;
use PluginPlatform\Core\Mechanisms\FileStorage\DTO\TemporaryFile;
use PluginPlatform\Core\Mechanisms\FileStorage\Services\StorageService;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\DTO\ImageData;
use PluginPlatform\Shelf\Enums\ShelfImageSource;
use PluginPlatform\Shelf\Enums\ShelfTargetType;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Images of titles and people. Uploaded and cached images live in the Core file storage (protected medias) and are
 * shown through a temporary signed URL (routes/public.php previewShelfImage); provider images are shown from the
 * provider's CDN. Callers authorize: this service has no Data Access action of its own.
 */
class ShelfImageService extends BaseService implements ShelfImageServiceInterface
{
    public const PREVIEW_ROUTE = 'shelf.api.previewShelfImage';

    private const PREVIEW_MINUTES = 240;

    private const SOURCE_RANK = [
        'uploaded' => 3,
        'cached' => 2,
        'provider' => 1,
    ];

    private const MEDIABLE_TYPES = [
        'title' => 'shelf_title',
        'person' => 'shelf_person',
        'season' => 'shelf_season',
        'unit' => 'shelf_unit',
    ];

    public function __construct(
        private readonly ShelfImageRepositoryInterface $imageRepository,
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly UploadFileServiceContract $uploadFileService,
        private readonly StorageService $storageService,
        private readonly ProviderHttpClient $httpClient,
        private readonly TemporaryFileServiceContract $temporaryFileService,
    ) {}

    public function getImageUrls(string $targetType, array $targetIds, ?array $kinds = null): array
    {
        $best = [];
        foreach ($this->imageRepository->getImagesOfTargets($targetType, $targetIds, $kinds) as $image) {
            $current = $best[$image->target_id][$image->kind] ?? null;
            if ($current === null || $this->rank($image) > $this->rank($current)) {
                $best[$image->target_id][$image->kind] = $image;
            }
        }

        $urls = [];
        foreach ($best as $targetId => $images) {
            foreach ($images as $kind => $image) {
                $url = $this->imageUrl($image);
                if ($url !== null) {
                    $urls[(int) $targetId][$kind] = $url;
                }
            }
        }

        return $urls;
    }

    public function uploadImage(string $targetType, int $targetId, string $kind, UploadedFile $file): ShelfImage
    {
        return DB::transaction(function () use ($targetType, $targetId, $kind, $file): ShelfImage {
            $media = $this->uploadFileService->upload($file, [
                'is_protected' => true,
                'mediable_id' => $targetId,
                'mediable_type' => self::MEDIABLE_TYPES[$targetType] ?? $targetType,
            ]);

            $image = $this->imageRepository->create([
                'target_type' => $targetType,
                'target_id' => $targetId,
                ...$this->ownerKeys($targetType, $targetId),
                'kind' => $kind,
                'source' => ShelfImageSource::UPLOADED->value,
                'media_id' => $media->id,
                'is_primary' => true,
            ]);
            $this->imageRepository->clearPrimary($targetType, $targetId, $kind, $image->id);

            return $image;
        });
    }

    public function attachProviderImage(string $targetType, int $targetId, string $provider, ImageData $image): ShelfImage
    {
        $row = $this->imageRepository->findProviderImage($targetType, $targetId, $image->kind, $provider, $image->path)
            ?? $this->imageRepository->create([
                'target_type' => $targetType,
                'target_id' => $targetId,
                ...$this->ownerKeys($targetType, $targetId),
                'kind' => $image->kind,
                'source' => ShelfImageSource::PROVIDER->value,
                'provider' => $provider,
                'provider_path' => $image->path,
                'locale' => $image->locale,
                'width' => $image->width,
                'height' => $image->height,
                'is_primary' => false,
            ]);

        if ($image->isPrimary && !$row->is_primary) {
            // A new provider picture replaces the previous provider/cached primary; an uploaded image still wins by source.
            $this->imageRepository->clearPrimary($targetType, $targetId, $image->kind, $row->id);
            $this->imageRepository->update($row, ['is_primary' => true]);
        }

        return $row;
    }

    public function cacheImages(string $targetType, array $targetIds): int
    {
        $cached = 0;
        foreach ($this->imageRepository->getUncachedProviderImages($targetType, $targetIds) as $image) {
            $url = $this->imageUrl($image);
            $bytes = $url === null ? null : $this->httpClient->download($url);
            if ($bytes === null) {
                continue;
            }

            $extension = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
            $extension = preg_match('/^[a-z0-9]{1,10}$/D', $extension) === 1 ? $extension : 'jpg';

            try {
                // The download only lives for this upload: a Core temporary file, deleted when the callback ends.
                $this->temporaryFileService->using('shelf', $extension, function (TemporaryFile $temp) use ($image, $targetType, $bytes, $extension): void {
                    file_put_contents($temp->absolutePath(), $bytes);
                    $media = $this->uploadFileService->upload(
                        new UploadedFile($temp->absolutePath(), $image->kind.'-'.$image->target_id.'.'.$extension, null, null, true),
                        [
                            'is_protected' => true,
                            'mediable_id' => $image->target_id,
                            'mediable_type' => self::MEDIABLE_TYPES[$targetType] ?? $targetType,
                        ],
                    );
                    $this->imageRepository->update($image, ['source' => ShelfImageSource::CACHED->value, 'media_id' => $media->id]);
                });
                $cached++;
            } catch (Throwable) {
                // A failed download keeps the provider URL: the image is still shown.
            }
        }

        return $cached;
    }

    /** A public signed link (routes/public.php): the signature authorizes it; getImageUrls() issues it inside authorized reads. */
    public function previewShelfImage(int $mediaId): BinaryFileResponse|StreamedResponse
    {
        if ($this->imageRepository->findByMediaId($mediaId) === null) {
            throw ShelfException::imageNotFound();
        }

        return $this->storageService->streamLocalFile($mediaId);
    }

    private function imageUrl(ShelfImage $image): ?string
    {
        if ($image->media_id !== null && !in_array($image->source, [ShelfImageSource::PROVIDER, ShelfImageSource::PROVIDER->value], true)) {
            try {
                return $this->storageService->generatePreviewUrl((int) $image->media_id, null, self::PREVIEW_ROUTE, self::PREVIEW_MINUTES);
            } catch (Throwable) {
                // The stored file is gone: fall back to the provider URL below.
            }
        }

        if (!filled($image->provider_path)) {
            return null;
        }

        if (str_starts_with((string) $image->provider_path, 'http')) {
            return (string) $image->provider_path;
        }

        if ($image->provider === null || !$this->providerRegistry->has($image->provider)) {
            return null;
        }

        return $this->providerRegistry->get($image->provider)->imageUrl((string) $image->provider_path, $image->kind);
    }

    /** The owner foreign keys of the file table: images belong to a title or a person. */
    private function ownerKeys(string $targetType, int $targetId): array
    {
        return [
            'title_id' => in_array($targetType, [ShelfTargetType::TITLE, ShelfTargetType::TITLE->value], true) ? $targetId : null,
            'person_id' => in_array($targetType, [ShelfTargetType::PERSON, ShelfTargetType::PERSON->value], true) ? $targetId : null,
        ];
    }

    private function rank(ShelfImage $image): int
    {
        return (self::SOURCE_RANK[$image->source] ?? 0) * 10 + ($image->is_primary ? 1 : 0);
    }
}
