<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature;

use Genie\Eav\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class MigrationsTest extends TestCase
{
    #[Test]
    public function it_runs_all_eav_migrations(): void
    {
        Artisan::call('migrate', ['--force' => true]);

        foreach ([
            'eav_sets',
            'eav_sets_translations',
            'eav_attributes',
            'eav_attributes_translations',
            'eav_values',
            'eav_values_translations',
            'eav_value_details',
            'eav_value_details_translations',
        ] as $table) {
            self::assertTrue(Schema::hasTable($table), "Missing table {$table}.");
        }

        self::assertTrue(Schema::hasColumn('eav_attributes', 'unit'));
        self::assertTrue(Schema::hasColumn('eav_attributes', 'access_modifier'));
        self::assertTrue(Schema::hasColumn('eav_attributes', 'sort_order'));
    }
}
