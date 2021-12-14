<?php

namespace Blutui\Canvas\Facade;

use Illuminate\Support\Facades\Facade;

class Canvas extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor()
    {
        return 'canvas';
    }
}
