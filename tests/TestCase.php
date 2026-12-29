<?php

declare(strict_types=1);

namespace Genie\Eav\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            \Genie\Polyglot\ServiceProvider::class,
            \Genie\Eav\ServiceProvider::class,
        ];
    }
}
