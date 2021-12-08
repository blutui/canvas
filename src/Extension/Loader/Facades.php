<?php

namespace Blutui\Canvas\Extension\Loader;

use Blutui\Canvas\Extension\Loader\Facade\Caller;
use Twig\Extension\GlobalsInterface;

class Facades extends Loader implements GlobalsInterface
{
    public function getGlobals(): array
    {
        $load = $this->config->get('canvas.extensions.facades', []);
        $globals = [];

        foreach ($load as $facade => $options) {
            list($facade, $callable, $options) = $this->parseCallable($facade, $options);

            $globals[$facade] = new Caller($callable, $options);
        }

        return $globals;
    }
}
