<?php

namespace Blutui\Canvas;

use Illuminate\Contracts\Container\Container;
use Twig\Environment;
use Twig\Loader\LoaderInterface;

class Canvas extends Environment
{
    const CANVAS_VERSION = '1.1.1';

    /**
     * @var \Illuminate\Contracts\Container\Container
     */
    protected $app;

    public function __construct(LoaderInterface $loader, $options = [], Container $app = null)
    {
        if (isset($options['autoescape']) && true === $options['autoescape']) {
            $options['autoescape'] = 'html';
        }

        parent::__construct($loader, $options);

        $this->app = $app;
    }

    public function setPaths(array $paths)
    {
        $this->app['view']->getFinder()->setPaths($paths);
    }
}
