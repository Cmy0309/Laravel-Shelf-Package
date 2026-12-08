<?php

use PluginPlatform\Shelf\Enums\ShelfCategory;
use PluginPlatform\Shelf\Enums\ShelfFavoriteState;
use PluginPlatform\Shelf\Enums\ShelfImageKind;
use PluginPlatform\Shelf\Enums\ShelfImageSource;
use PluginPlatform\Shelf\Enums\ShelfMeasureUnit;
use PluginPlatform\Shelf\Enums\ShelfReleaseStatus;
use PluginPlatform\Shelf\Enums\ShelfReportStatus;
use PluginPlatform\Shelf\Enums\ShelfRunStatus;
use PluginPlatform\Shelf\Enums\ShelfSyncStatus;
use PluginPlatform\Shelf\Enums\ShelfTargetType;
use PluginPlatform\Shelf\Enums\ShelfUnitKind;
use PluginPlatform\Shelf\Enums\ShelfUnitVariant;
use PluginPlatform\Shelf\Enums\ShelfUserTitleStatus;
use PluginPlatform\Shelf\Enums\ShelfValueMapKind;
use PluginPlatform\Shelf\Enums\ShelfValueMapStatus;
use PluginPlatform\Shelf\Enums\ShelfValueSource;

return [
    'shelf_category' => [
        'dict_name' => 'Shelf Category',
        'value' => [
            ShelfCategory::VIDEO->value => 'Video',
            ShelfCategory::READING->value => 'Reading',
            ShelfCategory::AUDIO->value => 'Audio',
        ],
    ],
    'shelf_image_kind' => [
        'dict_name' => 'Shelf Image Kind',
        'value' => [
            ShelfImageKind::POSTER->value => 'Poster',
            ShelfImageKind::BACKDROP->value => 'Backdrop',
            ShelfImageKind::BANNER->value => 'Banner',
            ShelfImageKind::LOGO->value => 'Logo',
            ShelfImageKind::STILL->value => 'Still',
            ShelfImageKind::AVATAR->value => 'Avatar',
        ],
    ],
    'shelf_image_source' => [
        'dict_name' => 'Shelf Image Source',
        'value' => [
            ShelfImageSource::PROVIDER->value => 'Provider',
            ShelfImageSource::CACHED->value => 'Cached',
            ShelfImageSource::UPLOADED->value => 'Uploaded',
        ],
    ],
    'shelf_measure_unit' => [
        'dict_name' => 'Shelf Measure Unit',
        'value' => [
            ShelfMeasureUnit::SECOND->value => 'Second',
            ShelfMeasureUnit::PAGE->value => 'Page',
            ShelfMeasureUnit::PERCENT->value => 'Percent',
            ShelfMeasureUnit::CHAPTER->value => 'Chapter',
        ],
    ],
    'shelf_release_status' => [
        'dict_name' => 'Shelf Release Status',
        'value' => [
            ShelfReleaseStatus::UPCOMING->value => 'Upcoming',
            ShelfReleaseStatus::ONGOING->value => 'Ongoing',
            ShelfReleaseStatus::HIATUS->value => 'Hiatus',
            ShelfReleaseStatus::COMPLETED->value => 'Completed',
            ShelfReleaseStatus::CANCELLED->value => 'Cancelled',
        ],
    ],
    'shelf_favorite_state' => [
        'dict_name' => 'Shelf Favourite State',
        'value' => [
            ShelfFavoriteState::FAVORITE->value => 'Favourite',
            ShelfFavoriteState::NOT_FAVORITE->value => 'Not Favourite',
        ],
    ],
    'shelf_report_status' => [
        'dict_name' => 'Shelf Report Status',
        'value' => [
            ShelfReportStatus::PENDING->value => 'Pending',
            ShelfReportStatus::ACCEPTED->value => 'Accepted',
            ShelfReportStatus::REJECTED->value => 'Rejected',
        ],
    ],
    'shelf_run_status' => [
        'dict_name' => 'Shelf Run Status',
        'value' => [
            ShelfRunStatus::IN_PROGRESS->value => 'In Progress',
            ShelfRunStatus::COMPLETED->value => 'Completed',
            ShelfRunStatus::DROPPED->value => 'Dropped',
        ],
    ],
    'shelf_sync_status' => [
        'dict_name' => 'Shelf Sync Status',
        'value' => [
            ShelfSyncStatus::SUCCESS->value => 'Success',
            ShelfSyncStatus::PARTIAL->value => 'Partial',
            ShelfSyncStatus::FAILED->value => 'Failed',
        ],
    ],
    'shelf_target_type' => [
        'dict_name' => 'Shelf Target Type',
        'value' => [
            ShelfTargetType::TITLE->value => 'Title',
            ShelfTargetType::SEASON->value => 'Season',
            ShelfTargetType::UNIT->value => 'Unit',
            ShelfTargetType::PERSON->value => 'Person',
        ],
    ],
    'shelf_unit_kind' => [
        'dict_name' => 'Shelf Unit Kind',
        'value' => [
            ShelfUnitKind::EPISODE->value => 'Episode',
            ShelfUnitKind::ISSUE->value => 'Issue',
            ShelfUnitKind::CHAPTER->value => 'Chapter',
            ShelfUnitKind::TRACK->value => 'Track',
        ],
    ],
    'shelf_unit_variant' => [
        'dict_name' => 'Shelf Unit Variant',
        'value' => [
            ShelfUnitVariant::REGULAR->value => 'Regular',
            ShelfUnitVariant::SPECIAL->value => 'Special',
            ShelfUnitVariant::EXTRA->value => 'Extra',
            ShelfUnitVariant::OVA->value => 'OVA',
            ShelfUnitVariant::RECAP->value => 'Recap',
        ],
    ],
    'shelf_user_title_status' => [
        'dict_name' => 'Shelf User Title Status',
        'value' => [
            ShelfUserTitleStatus::INTERESTED->value => 'Interested',
            ShelfUserTitleStatus::WAITING->value => 'Waiting For Release',
            ShelfUserTitleStatus::IN_PROGRESS->value => 'In Progress',
            ShelfUserTitleStatus::DROPPED->value => 'Dropped',
            ShelfUserTitleStatus::COMPLETED->value => 'Completed',
        ],
    ],
    'shelf_value_map_kind' => [
        'dict_name' => 'Shelf Value Map Kind',
        'value' => [
            ShelfValueMapKind::TYPE->value => 'Type',
            ShelfValueMapKind::GENRE->value => 'Genre',
            ShelfValueMapKind::COUNTRY->value => 'Country',
            ShelfValueMapKind::LANGUAGE->value => 'Language',
            ShelfValueMapKind::CREDIT_ROLE->value => 'Credit Role',
            ShelfValueMapKind::PLATFORM->value => 'Platform',
        ],
    ],
    'shelf_value_map_status' => [
        'dict_name' => 'Shelf Value Map Status',
        'value' => [
            ShelfValueMapStatus::PENDING->value => 'Pending',
            ShelfValueMapStatus::MAPPED->value => 'Mapped',
            ShelfValueMapStatus::IGNORED->value => 'Ignored',
        ],
    ],
    'shelf_value_source' => [
        'dict_name' => 'Shelf Value Source',
        'value' => [
            ShelfValueSource::PROVIDER->value => 'Provider',
            ShelfValueSource::MANUAL->value => 'Manual',
        ],
    ],
];
