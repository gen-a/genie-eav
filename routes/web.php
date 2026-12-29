<?php

declare(strict_types=1);

use Genie\Eav\Admin\Http\Controllers\Web\EavAttributeController;
use Genie\Eav\Admin\Http\Controllers\Web\EavSetController;
use Genie\Eav\Admin\Http\Controllers\Web\EavValueController;
use Genie\Eav\Admin\Http\Middleware\RemoveLocaleRouteParameter;
use Genie\Polyglot\Polyglot;
use Illuminate\Support\Facades\Route;

$middleware = config('eav.admin.middleware.web', ['web']);
$middleware = is_array($middleware) ? $middleware : [$middleware];

Polyglot::localizeRoutes(function () use ($middleware): void {
    Route::middleware([...$middleware, RemoveLocaleRouteParameter::class])
        ->prefix(config('eav.admin.web_prefix', 'admin'))
        ->name('eav_')
        ->group(function (): void {
            Route::resource('eav_attributes', EavAttributeController::class)
                ->except(['show'])
                ->parameters(['eav_attributes' => 'attribute'])
                ->names([
                    'index' => 'attributes.index',
                    'create' => 'attributes.create',
                    'store' => 'attributes.store',
                    'edit' => 'attributes.edit',
                    'update' => 'attributes.update',
                    'destroy' => 'attributes.destroy',
                ]);

            Route::resource('eav_values', EavValueController::class)
                ->except(['show'])
                ->parameters(['eav_values' => 'value'])
                ->names([
                    'index' => 'values.index',
                    'create' => 'values.create',
                    'store' => 'values.store',
                    'edit' => 'values.edit',
                    'update' => 'values.update',
                    'destroy' => 'values.destroy',
                ]);

            Route::resource('eav_sets', EavSetController::class)
                ->except(['show'])
                ->parameters(['eav_sets' => 'set'])
                ->names([
                    'index' => 'sets.index',
                    'create' => 'sets.create',
                    'store' => 'sets.store',
                    'edit' => 'sets.edit',
                    'update' => 'sets.update',
                    'destroy' => 'sets.destroy',
                ]);
        });
});
