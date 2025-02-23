<?php

namespace Blutui\Canvas;

use Illuminate\Contracts\Container\Container;
use Twig\Environment;
use Twig\Loader\LoaderInterface;

class Canvas extends Environment
{
    /**
     * The current Canvas version.
     */
    const CANVAS_VERSION = '2.2.0';

    /**
     * The application container instance.
     */
    protected ?Container $app;

    /**
     * Create a new Canvas instance.
     */
    public function __construct(LoaderInterface $loader, array $options = [], ?Container $app = null)
    {
        if (isset($options['autoescape']) && $options['autoescape'] === true) {
            $options['autoescape'] = 'html';
        }

        parent::__construct($loader, $options);

        $this->app = $app;
    }

    /**
     * Set the Canvas file paths.
     */
    public function setPaths(array $paths): void
    {
        $this->app['view']->getFinder()->setPaths($paths);
    }
}
