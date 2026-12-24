<?php

namespace PluginPlatform\Shelf\Services;

use Illuminate\Http\UploadedFile;
use PluginPlatform\Core\Mechanisms\DataPermission\Services\DataAccessManager;
use PluginPlatform\Core\Services\BaseService;
use PluginPlatform\Shelf\Contracts\ShelfPersonCreditsSourceContract;
use PluginPlatform\Shelf\Enums\ShelfValueSource;
use PluginPlatform\Shelf\Exceptions\ShelfException;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonServiceInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Services\Internal\ShelfDiscoverAggregator;
use PluginPlatform\Shelf\Services\Internal\ShelfTitleCardBuilder;
use Throwable;

/**
 * The person page: the person's titles already in the library, plus (from providers that list a person's credits)
 * the titles not in the library yet, so a user can find and record what they watched by following an actor.
 */
class ShelfPersonService extends BaseService implements ShelfPersonServiceInterface
{
    private const WRITABLE_FIELDS = ['name', 'original_name', 'birth_date', 'known_for_role'];

    public function __construct(
        private readonly ShelfPersonRepositoryInterface $personRepository,
        private readonly ShelfExternalIdRepositoryInterface $externalIdRepository,
        private readonly ShelfImageServiceInterface $imageService,
        private readonly ShelfProviderRegistry $providerRegistry,
        private readonly ShelfTitleCardBuilder $cardBuilder,
        private readonly ShelfDiscoverAggregator $discoverAggregator,
        private readonly DataAccessManager $dataAccessManager,
    ) {}

    public function getShelfPersonById(string|int|null $id): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $person = $this->findPerson($id);
        $userId = auth()->id() === null ? null : (int) auth()->id();
        $credits = $this->personRepository->getCreditsOfPerson($person);

        $titles = $credits->map(fn (ShelfCredit $credit) => $credit->title)->filter()->unique('id')->values();
        $cards = collect($this->cardBuilder->build($titles->all(), $userId))->keyBy('id');
        $roles = [];
        foreach ($credits as $credit) {
            $roles[$credit->title_id][] = array_filter(['role' => $credit->role, 'character_name' => $credit->character_name]);
        }

        $externalIds = $this->externalIdRepository->getOfTarget('person', (int) $person->id);

        return [
            'person' => $this->dataAccessManager->projectCurrentOutput([
                'id' => $person->id,
                'name' => $person->name,
                'original_name' => $person->original_name,
                'birth_date' => $person->birth_date?->format('Y-m-d'),
                'known_for_role' => $person->known_for_role,
                'field_sources' => $person->field_sources ?? [],
                'avatar_url' => $this->imageService->getImageUrls('person', [(int) $person->id], ['avatar'])[$person->id]['avatar'] ?? null,
                'external_ids' => $externalIds->map(fn (ShelfExternalId $externalId): array => $externalId->only(['provider', 'external_type', 'external_id', 'url']))->values()->all(),
            ]),
            'titles' => $titles->map(fn ($title): array => [...($cards->get($title->id) ?? []), 'credits' => $roles[$title->id] ?? []])->values()->all(),
            'provider_titles' => $this->providerTitles($externalIds->all(), $userId),
        ];
    }

    public function editShelfPerson(array $data): bool
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $person = $this->findPerson($data['id'] ?? null);
        $input = array_intersect_key($this->dataAccessManager->filterCurrentInput($person, $data), array_flip(self::WRITABLE_FIELDS));
        $sources = $person->field_sources ?? [];
        foreach (array_keys($input) as $field) {
            $sources[$field] = ['source' => ShelfValueSource::MANUAL->value];
        }

        return $this->personRepository->update($person, [...$input, 'field_sources' => $sources]);
    }

    public function uploadShelfPersonImage(array $data, UploadedFile $file): array
    {
        $this->dataAccessManager->authorizeCurrentAction();

        $person = $this->findPerson($data['person_id'] ?? null);
        $this->imageService->uploadImage('person', (int) $person->id, 'avatar', $file);

        return ['url' => $this->imageService->getImageUrls('person', [(int) $person->id], ['avatar'])[$person->id]['avatar'] ?? null];
    }

    /**
     * @param  list<ShelfExternalId>  $externalIds
     * @return list<array<string, mixed>> provider credits merged into one card per title; a provider that fails is skipped
     */
    private function providerTitles(array $externalIds, ?int $userId): array
    {
        $lists = [];
        foreach ($externalIds as $externalId) {
            if (!$this->providerRegistry->has($externalId->provider)) {
                continue;
            }
            $provider = $this->providerRegistry->get($externalId->provider);
            if (!$provider instanceof ShelfPersonCreditsSourceContract || !$provider->isConfigured()) {
                continue;
            }
            try {
                $lists[] = $provider->fetchPersonCredits($externalId->external_id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $lists === [] ? [] : $this->discoverAggregator->merge($lists, $userId);
    }

    private function findPerson(string|int|null $id): ShelfPerson
    {
        if (!$id) {
            throw ShelfException::personNotFound();
        }

        $person = $this->personRepository->findById($id) ?? throw ShelfException::personNotFound();
        $this->dataAccessManager->authorizeCurrentRow($person);

        return $person;
    }
}
