<?php

namespace Tests;

use Blutui\Canvas\CanvasServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            CanvasServiceProvider::class,
        ];
    }
}
