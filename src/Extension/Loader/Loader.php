<?php

namespace Blutui\Canvas\Extension\Loader;

use Illuminate\Contracts\Config\Repository as Config;
use Twig\Extension\AbstractExtension;

abstract class Loader extends AbstractExtension
{
    protected $config;

    /**
     * Create a new Loader instance.
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * Parse callable & options.
     *
     * @param int|string   $method
     * @param string|array $callable
     *
     * @return array
     */
    protected function parseCallable($method, $callable)
    {
        $options = [];

        if (is_array($callable)) {
            $options = $callable;

            if (isset($options['callable'])) {
                $callable = $options['callable'];
                unset($options['callable']);
            } else {
                $callable = $method;
            }
        }

        // Support Laravel style class@method syntax
        if (is_string($callable)) {
            // Check for numeric index
            if (! is_string($method)) {
                $method = $callable;
            }

            if (strpos($callable, '@') !== false) {
                $callable = explode('@', $callable, 2);
            }
        }

        return [$method, $callable, $options];
    }
}
