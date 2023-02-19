<?php

namespace Blutui\Canvas\Facades;

use Illuminate\Support\Facades\Facade;

class Canvas extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'canvas';
    }
}
