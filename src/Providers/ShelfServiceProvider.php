<?php

namespace PluginPlatform\Shelf\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use PluginPlatform\Core\Mechanisms\Health\Services\HealthCheckRegistry;
use PluginPlatform\Core\Providers\BaseServiceProvider;
use PluginPlatform\Shelf\Console\AdvanceShelfReleasesCommand;
use PluginPlatform\Shelf\Console\SendShelfReleaseRemindersCommand;
use PluginPlatform\Shelf\Console\SyncOngoingShelfTitlesCommand;
use PluginPlatform\Shelf\Console\SyncShelfTitleCommand;
use PluginPlatform\Shelf\Interfaces\ShelfCalendarServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfDiscoverServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfExternalIdRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImageServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfImportServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfPersonServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfRecordServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfReleaseReportServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSeasonServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncRunServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfSyncServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleManagementServiceInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleMergeRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfTitleRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapRepositoryInterface;
use PluginPlatform\Shelf\Interfaces\ShelfValueMapServiceInterface;
use PluginPlatform\Shelf\Mechanisms\Catalog\ShelfProviderRegistry;
use PluginPlatform\Shelf\Mechanisms\Catalog\Sources\AniListSource;
use PluginPlatform\Shelf\Mechanisms\Catalog\Sources\BangumiSource;
use PluginPlatform\Shelf\Mechanisms\Catalog\Sources\TmdbSource;
use PluginPlatform\Shelf\Mechanisms\Catalog\Sources\TvmazeSource;
use PluginPlatform\Shelf\Mechanisms\Health\ShelfProviderHealthCheck;
use PluginPlatform\Shelf\Models\ShelfCredit;
use PluginPlatform\Shelf\Models\ShelfExternalId;
use PluginPlatform\Shelf\Models\ShelfImage;
use PluginPlatform\Shelf\Models\ShelfLog;
use PluginPlatform\Shelf\Models\ShelfPerson;
use PluginPlatform\Shelf\Models\ShelfReleaseReport;
use PluginPlatform\Shelf\Models\ShelfRun;
use PluginPlatform\Shelf\Models\ShelfSeason;
use PluginPlatform\Shelf\Models\ShelfSyncRun;
use PluginPlatform\Shelf\Models\ShelfTitle;
use PluginPlatform\Shelf\Models\ShelfTitleGenre;
use PluginPlatform\Shelf\Models\ShelfTitleName;
use PluginPlatform\Shelf\Models\ShelfTitlePlatform;
use PluginPlatform\Shelf\Models\ShelfUnit;
use PluginPlatform\Shelf\Models\ShelfUserTitle;
use PluginPlatform\Shelf\Models\ShelfValueMap;
use PluginPlatform\Shelf\Repositories\ShelfExternalIdRepository;
use PluginPlatform\Shelf\Repositories\ShelfImageRepository;
use PluginPlatform\Shelf\Repositories\ShelfPersonRepository;
use PluginPlatform\Shelf\Repositories\ShelfRecordRepository;
use PluginPlatform\Shelf\Repositories\ShelfReleaseReportRepository;
use PluginPlatform\Shelf\Repositories\ShelfSeasonRepository;
use PluginPlatform\Shelf\Repositories\ShelfSyncRunRepository;
use PluginPlatform\Shelf\Repositories\ShelfTitleMergeRepository;
use PluginPlatform\Shelf\Repositories\ShelfTitleRepository;
use PluginPlatform\Shelf\Repositories\ShelfValueMapRepository;
use PluginPlatform\Shelf\Services\Internal\ProviderHttpClient;
use PluginPlatform\Shelf\Services\ShelfCalendarService;
use PluginPlatform\Shelf\Services\ShelfDiscoverService;
use PluginPlatform\Shelf\Services\ShelfImageService;
use PluginPlatform\Shelf\Services\ShelfImportService;
use PluginPlatform\Shelf\Services\ShelfPersonService;
use PluginPlatform\Shelf\Services\ShelfRecordService;
use PluginPlatform\Shelf\Services\ShelfReleaseReportService;
use PluginPlatform\Shelf\Services\ShelfSeasonService;
use PluginPlatform\Shelf\Services\ShelfSyncRunService;
use PluginPlatform\Shelf\Services\ShelfSyncService;
use PluginPlatform\Shelf\Services\ShelfTitleManagementService;
use PluginPlatform\Shelf\Services\ShelfValueMapService;

/**
 * Shelf: a personal watch history (local only, not in the Plugin Registry). Title data comes from the providers
 * tagged 'shelf.providers'; adding a provider is one Sources class plus one entry in PROVIDERS.
 */
class ShelfServiceProvider extends BaseServiceProvider
{
    private const PROVIDERS = [
        TmdbSource::class,
        BangumiSource::class,
        AniListSource::class,
        TvmazeSource::class,
    ];

    protected array $commands = [
        SyncOngoingShelfTitlesCommand::class,
        SyncShelfTitleCommand::class,
        AdvanceShelfReleasesCommand::class,
        SendShelfReleaseRemindersCommand::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(ShelfCalendarServiceInterface::class, ShelfCalendarService::class);
        $this->app->singleton(ShelfDiscoverServiceInterface::class, ShelfDiscoverService::class);
        $this->app->singleton(ShelfExternalIdRepositoryInterface::class, ShelfExternalIdRepository::class);
        $this->app->singleton(ShelfImageRepositoryInterface::class, ShelfImageRepository::class);
        $this->app->singleton(ShelfImageServiceInterface::class, ShelfImageService::class);
        $this->app->singleton(ShelfImportServiceInterface::class, ShelfImportService::class);
        $this->app->singleton(ShelfPersonRepositoryInterface::class, ShelfPersonRepository::class);
        $this->app->singleton(ShelfPersonServiceInterface::class, ShelfPersonService::class);
        $this->app->singleton(ShelfRecordRepositoryInterface::class, ShelfRecordRepository::class);
        $this->app->singleton(ShelfRecordServiceInterface::class, ShelfRecordService::class);
        $this->app->singleton(ShelfReleaseReportRepositoryInterface::class, ShelfReleaseReportRepository::class);
        $this->app->singleton(ShelfReleaseReportServiceInterface::class, ShelfReleaseReportService::class);
        $this->app->singleton(ShelfSeasonRepositoryInterface::class, ShelfSeasonRepository::class);
        $this->app->singleton(ShelfSeasonServiceInterface::class, ShelfSeasonService::class);
        $this->app->singleton(ShelfSyncRunRepositoryInterface::class, ShelfSyncRunRepository::class);
        $this->app->singleton(ShelfSyncRunServiceInterface::class, ShelfSyncRunService::class);
        $this->app->singleton(ShelfSyncServiceInterface::class, ShelfSyncService::class);
        $this->app->singleton(ShelfTitleManagementServiceInterface::class, ShelfTitleManagementService::class);
        $this->app->singleton(ShelfTitleMergeRepositoryInterface::class, ShelfTitleMergeRepository::class);
        $this->app->singleton(ShelfTitleRepositoryInterface::class, ShelfTitleRepository::class);
        $this->app->singleton(ShelfValueMapRepositoryInterface::class, ShelfValueMapRepository::class);
        $this->app->singleton(ShelfValueMapServiceInterface::class, ShelfValueMapService::class);

        $this->app->singleton(ProviderHttpClient::class);
        foreach (self::PROVIDERS as $provider) {
            $this->app->singleton($provider);
        }
        $this->app->tag(self::PROVIDERS, 'shelf.providers');
        $this->app->singleton(ShelfProviderRegistry::class, fn ($app): ShelfProviderRegistry => new ShelfProviderRegistry($app->tagged('shelf.providers')));
        $this->app->tag([ShelfProviderHealthCheck::class], HealthCheckRegistry::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        // Signed image links (routes/public.php): a poster wall loads many images at once.
        RateLimiter::for('shelf-images', fn (Request $request): Limit => Limit::perMinute(1200)->by((string) $request->ip()));

        Relation::morphMap([
            'shelf_credit' => ShelfCredit::class,
            'shelf_external_id' => ShelfExternalId::class,
            'shelf_image' => ShelfImage::class,
            'shelf_log' => ShelfLog::class,
            'shelf_person' => ShelfPerson::class,
            'shelf_release_report' => ShelfReleaseReport::class,
            'shelf_run' => ShelfRun::class,
            'shelf_season' => ShelfSeason::class,
            'shelf_sync_run' => ShelfSyncRun::class,
            'shelf_title' => ShelfTitle::class,
            'shelf_title_genre' => ShelfTitleGenre::class,
            'shelf_title_name' => ShelfTitleName::class,
            'shelf_title_platform' => ShelfTitlePlatform::class,
            'shelf_unit' => ShelfUnit::class,
            'shelf_user_title' => ShelfUserTitle::class,
            'shelf_value_map' => ShelfValueMap::class,
        ]);

        $this->scheduleCommand('shelf:sync-ongoing', 'shelf_sync_ongoing_cron');
        $this->scheduleCommand('shelf:advance-releases', 'shelf_advance_releases_cron');
        $this->scheduleCommand('shelf:release-reminders', 'shelf_release_reminders_cron');
    }
}
