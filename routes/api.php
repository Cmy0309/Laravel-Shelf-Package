<?php

use Illuminate\Support\Facades\Route;
use PluginPlatform\Shelf\Controllers\ShelfDiscoverController;
use PluginPlatform\Shelf\Controllers\ShelfMaintenanceController;
use PluginPlatform\Shelf\Controllers\ShelfPersonController;
use PluginPlatform\Shelf\Controllers\ShelfRecordController;
use PluginPlatform\Shelf\Controllers\ShelfTitleController;

Route::prefix('v1')->group(function () {
    Route::prefix('shelf')->group(function () {
        // My shelf: every record query is also limited to the signed-in user by the services.
        Route::controller(ShelfRecordController::class)->group(function () {
            Route::middleware([
                'permission:shelf_record:list',
                'data-access:shelf.record,list',
            ])->group(function () {
                Route::get('getShelfRecordList', 'getShelfRecordList');
                Route::get('getShelfRecordListMetadata', 'getShelfRecordListMetadata');
                Route::get('getShelfHomeSummary', 'getShelfHomeSummary');
            });

            Route::middleware([
                'permission:shelf_record:create,shelf_record:edit',
                'data-access:shelf.record,edit',
            ])->group(function () {
                Route::post('saveShelfUserTitle', 'saveShelfUserTitle');
                Route::post('markShelfTitleWatched', 'markShelfTitleWatched');
                Route::post('plusOneShelfRun', 'plusOneShelfRun');
                Route::post('startShelfRun', 'startShelfRun');
            });

            Route::middleware([
                'permission:shelf_record:edit',
                'data-access:shelf.record,edit',
            ])->group(function () {
                Route::post('setShelfCurrentRun', 'setShelfCurrentRun');
                Route::put('updateShelfRun', 'updateShelfRun');
                Route::post('toggleShelfUnit', 'toggleShelfUnit');
                Route::post('markShelfUnitsUpTo', 'markShelfUnitsUpTo');
                Route::post('saveShelfUnitPosition', 'saveShelfUnitPosition');
            });

            Route::middleware([
                'permission:shelf_record:delete',
                'data-access:shelf.record,delete',
            ])->group(function () {
                Route::delete('removeShelfUserTitle', 'removeShelfUserTitle');
                Route::delete('deleteShelfRun', 'deleteShelfRun');
            });
        });

        Route::controller(ShelfDiscoverController::class)->group(function () {
            Route::middleware([
                'permission:shelf_discover:view',
                'data-access:shelf.discover,view',
            ])->group(function () {
                Route::get('getShelfDiscoverList', 'getShelfDiscoverList');
                Route::get('searchShelfProviders', 'searchShelfProviders');
                Route::get('getShelfProviderList', 'getShelfProviderList');
                Route::post('previewShelfTitle', 'previewShelfTitle');
            });

            Route::get('getShelfCalendar', 'getShelfCalendar')
                ->middleware(['permission:shelf_calendar:view', 'data-access:shelf.discover,view']);

            Route::middleware([
                'permission:shelf_title:import',
                'data-access:shelf.title,import',
            ])->group(function () {
                Route::post('importShelfTitle', 'importShelfTitle');
                Route::post('batchMarkShelfTitles', 'batchMarkShelfTitles');
            });
        });

        Route::controller(ShelfTitleController::class)->group(function () {
            Route::middleware([
                'permission:shelf_title:list',
                'data-access:shelf.title,list',
            ])->group(function () {
                Route::get('getShelfTitleList', 'getShelfTitleList');
                Route::get('getShelfTitleListMetadata', 'getShelfTitleListMetadata');
            });

            Route::get('getShelfTitleOptions', 'getShelfTitleOptions')
                ->middleware(['permission:shelf_title:list,shelf_title:view,shelf_title:create,shelf_title:edit', 'data-access:shelf.title,view']);

            Route::get('getShelfTitleById', 'getShelfTitleById')
                ->middleware(['permission:shelf_title:view', 'data-access:shelf.title,view']);

            Route::middleware([
                'permission:shelf_title:create',
                'data-access:shelf.title,create',
            ])->group(function () {
                Route::get('getShelfTitleFrontendConfig', 'getShelfTitleFrontendConfig');
                Route::post('createShelfTitle', 'createShelfTitle');
            });

            Route::middleware([
                'permission:shelf_title:edit',
                'data-access:shelf.title,edit',
            ])->group(function () {
                Route::get('getEditShelfTitleById', 'getShelfTitleById');
                Route::put('editShelfTitle', 'editShelfTitle');
                Route::post('uploadShelfTitleImage', 'uploadShelfTitleImage');
                Route::post('saveShelfSeason', 'saveShelfSeason');
                Route::delete('deleteShelfSeason', 'deleteShelfSeason');
                Route::post('setShelfReleasedUpTo', 'setShelfReleasedUpTo');
            });

            Route::delete('deleteShelfTitle', 'deleteShelfTitle')
                ->middleware(['permission:shelf_title:delete', 'data-access:shelf.title,delete']);

            Route::middleware([
                'permission:shelf_title:sync',
                'data-access:shelf.title,sync',
            ])->group(function () {
                Route::post('syncShelfTitle', 'syncShelfTitle');
                Route::post('setShelfPrimaryProvider', 'setShelfPrimaryProvider');
            });

            Route::post('mergeShelfTitles', 'mergeShelfTitles')
                ->middleware(['permission:shelf_title:merge', 'data-access:shelf.title,merge']);
        });

        Route::controller(ShelfPersonController::class)->group(function () {
            Route::get('getShelfPersonById', 'getShelfPersonById')
                ->middleware(['permission:shelf_person:view', 'data-access:shelf.person,view']);

            Route::middleware([
                'permission:shelf_person:edit',
                'data-access:shelf.person,edit',
            ])->group(function () {
                Route::put('editShelfPerson', 'editShelfPerson');
                Route::post('uploadShelfPersonImage', 'uploadShelfPersonImage');
            });
        });

        Route::controller(ShelfMaintenanceController::class)->group(function () {
            Route::middleware([
                'permission:shelf_release_report:list',
                'data-access:shelf.release_report,list',
            ])->group(function () {
                Route::get('getShelfReleaseReportList', 'getShelfReleaseReportList');
                Route::get('getShelfReleaseReportListMetadata', 'getShelfReleaseReportListMetadata');
            });

            Route::post('createShelfReleaseReport', 'createShelfReleaseReport')
                ->middleware(['permission:shelf_release_report:create', 'data-access:shelf.release_report,create']);

            Route::post('handleShelfReleaseReport', 'handleShelfReleaseReport')
                ->middleware(['permission:shelf_release_report:handle', 'data-access:shelf.release_report,handle']);

            Route::middleware([
                'permission:shelf_value_map:list',
                'data-access:shelf.value_map,list',
            ])->group(function () {
                Route::get('getShelfValueMapList', 'getShelfValueMapList');
                Route::get('getShelfValueMapListMetadata', 'getShelfValueMapListMetadata');
            });

            Route::put('editShelfValueMap', 'editShelfValueMap')
                ->middleware(['permission:shelf_value_map:edit', 'data-access:shelf.value_map,edit']);

            Route::middleware([
                'permission:shelf_sync_run:list',
                'data-access:shelf.sync_run,list',
            ])->group(function () {
                Route::get('getShelfSyncRunList', 'getShelfSyncRunList');
                Route::get('getShelfSyncRunListMetadata', 'getShelfSyncRunListMetadata');
            });
        });
    });
});
