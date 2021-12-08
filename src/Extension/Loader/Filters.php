<?php

namespace Blutui\Canvas\Extension\Loader;

use Twig\TwigFilter;

class Filters extends Loader
{
    public function getName()
    {
        return 'Canvas_Extension_Loader_Filters';
    }

    public function getFilters()
    {
        $load = $this->config->get('canvas.extensions.filters', []);
        $filters = [];

        foreach ($load as $method => $callable) {
            list($method, $callable, $options) = $this->parseCallable($method, $callable);

            $filter = new TwigFilter(
                $method,
                function () use ($callable) {
                    return call_user_func_array($callable, func_get_args());
                },
                $options
            );

            $filters[] = $filter;
        }

        return $filters;
    }
}
