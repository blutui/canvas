<?php

namespace Blutui\Canvas\Extension\Loader;

use Twig\TwigFunction;

class Functions extends Loader
{
    public function getFunctions()
    {
        $load = $this->config->get('canvas.extensions.functions', []);
        $functions = [];

        foreach ($load as $method => $callable) {
            list($method, $callable, $options) = $this->parseCallable($method, $callable);

            $function = new TwigFunction(
                $method,
                function () use ($callable) {
                    return call_user_func_array($callable, func_get_args());
                },
                $options
            );

            $functions[] = $function;
        }

        return $functions;
    }
}
