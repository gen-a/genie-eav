<?php

declare(strict_types=1);

use Genie\Eav\Admin\Http\Controllers\Api\EavAttributeController;
use Genie\Eav\Admin\Http\Controllers\Api\EavSetController;
use Genie\Eav\Admin\Http\Controllers\Api\EavValueController;
use Genie\Eav\Admin\Http\Middleware\RemoveLocaleRouteParameter;
use Genie\Polyglot\Polyglot;
use Illuminate\Support\Facades\Route;

$middleware = config('eav.admin.middleware.api', ['api']);
$middleware = is_array($middleware) ? $middleware : [$middleware];

Route::middleware([...$middleware, RemoveLocaleRouteParameter::class])
    ->prefix(config('eav.admin.api_prefix', 'api'))
    ->group(function (): void {
        Polyglot::localizeRoutes(function (): void {
            Route::prefix(config('eav.admin.api_admin_prefix', 'admin'))
                ->name('api.eav_')
                ->group(function (): void {
                    Route::apiResource('eav_attributes', EavAttributeController::class)
                        ->parameters(['eav_attributes' => 'attribute'])
                        ->names([
                            'index' => 'attributes.index',
                            'store' => 'attributes.store',
                            'show' => 'attributes.show',
                            'update' => 'attributes.update',
                            'destroy' => 'attributes.destroy',
                        ]);

                    Route::apiResource('eav_values', EavValueController::class)
                        ->parameters(['eav_values' => 'value'])
                        ->names([
                            'index' => 'values.index',
                            'store' => 'values.store',
                            'show' => 'values.show',
                            'update' => 'values.update',
                            'destroy' => 'values.destroy',
                        ]);

                    Route::apiResource('eav_sets', EavSetController::class)
                        ->parameters(['eav_sets' => 'set'])
                        ->names([
                            'index' => 'sets.index',
                            'store' => 'sets.store',
                            'show' => 'sets.show',
                            'update' => 'sets.update',
                            'destroy' => 'sets.destroy',
                        ]);
                });
        });
    });
