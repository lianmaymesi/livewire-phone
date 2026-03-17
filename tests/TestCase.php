<?php

namespace Lianmaymesi\LivewirePhone\Tests;

use Lianmaymesi\LivewirePhone\LivewirePhoneServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewirePhoneServiceProvider::class,
        ];
    }
}
