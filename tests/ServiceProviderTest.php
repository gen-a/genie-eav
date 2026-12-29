<?php

declare(strict_types=1);

namespace Genie\Eav\Tests;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_merges_the_default_configuration(): void
    {
        self::assertTrue(config('eav.enabled'));
        self::assertSame(['web'], config('eav.admin.middleware.web'));
        self::assertSame(['api'], config('eav.admin.middleware.api'));
    }

    #[Test]
    public function it_registers_web_and_api_eav_set_routes(): void
    {
        self::assertNotNull(Route::getRoutes()->getByName('eav_sets.index'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_sets.store'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_sets.edit'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_sets.index'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_sets.show'));
        self::assertNotNull(Route::getRoutes()->getByName('__.api.eav_sets.index'));

        self::assertSame('/admin/eav_sets', route('eav_sets.index', [], false));
        self::assertSame('/admin/eav_sets', route('__.eav_sets.index', ['__locale__' => 'en'], false));
        self::assertSame('/uk/admin/eav_sets', route('__.eav_sets.index', ['__locale__' => 'uk'], false));
        self::assertSame('/api/admin/eav_sets', route('api.eav_sets.index', [], false));
        self::assertSame('/api/admin/eav_sets', route('__.api.eav_sets.index', ['__locale__' => 'en'], false));
        self::assertSame('/api/uk/admin/eav_sets', route('__.api.eav_sets.index', ['__locale__' => 'uk'], false));

        self::assertNotNull(Route::getRoutes()->getByName('eav_attributes.index'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_attributes.store'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_attributes.edit'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_attributes.index'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_attributes.show'));
        self::assertNotNull(Route::getRoutes()->getByName('__.api.eav_attributes.index'));
        self::assertSame('/admin/eav_attributes', route('eav_attributes.index', [], false));
        self::assertSame('/admin/eav_attributes', route('__.eav_attributes.index', ['__locale__' => 'en'], false));
        self::assertSame('/uk/admin/eav_attributes', route('__.eav_attributes.index', ['__locale__' => 'uk'], false));
        self::assertSame('/api/admin/eav_attributes', route('api.eav_attributes.index', [], false));
        self::assertSame(
            '/api/admin/eav_attributes',
            route('__.api.eav_attributes.index', ['__locale__' => 'en'], false),
        );
        self::assertSame(
            '/api/uk/admin/eav_attributes',
            route('__.api.eav_attributes.index', ['__locale__' => 'uk'], false),
        );

        self::assertNotNull(Route::getRoutes()->getByName('eav_values.index'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_values.store'));
        self::assertNotNull(Route::getRoutes()->getByName('eav_values.edit'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_values.index'));
        self::assertNotNull(Route::getRoutes()->getByName('api.eav_values.show'));
        self::assertNotNull(Route::getRoutes()->getByName('__.api.eav_values.index'));
        self::assertSame('/admin/eav_values', route('eav_values.index', [], false));
        self::assertSame('/admin/eav_values', route('__.eav_values.index', ['__locale__' => 'en'], false));
        self::assertSame('/uk/admin/eav_values', route('__.eav_values.index', ['__locale__' => 'uk'], false));
        self::assertSame('/api/admin/eav_values', route('api.eav_values.index', [], false));
        self::assertSame('/api/admin/eav_values', route('__.api.eav_values.index', ['__locale__' => 'en'], false));
        self::assertSame('/api/uk/admin/eav_values', route('__.api.eav_values.index', ['__locale__' => 'uk'], false));
    }
}
