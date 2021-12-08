<?php

namespace Blutui\Canvas\Extension\Loader;

use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class Globals extends AbstractExtension implements GlobalsInterface
{
    public function getGlobals(): array
    {
        $globals = app('view')->getShared();

        return $globals;
    }
}
