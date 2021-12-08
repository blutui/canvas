<?php

namespace Blutui\Canvas\Engine;

use Blutui\Canvas\Twig\Loader;
use ErrorException;
use Illuminate\View\Engines\CompilerEngine;
use Twig\Error\Error;
use Twig\Error\LoaderError;

class Twig extends CompilerEngine
{
    private $blacklist = [
        '__env',
        'app',
    ];

    /**
     * Data that is passed to all templates.
     *
     * @var array
     */
    protected $globalData = [];

    /**
     * The Twig compiler instance.
     *
     * @var \Blutui\Canvas\Engine\Compiler
     */
    protected $compiler;

    /**
     * Used to find the file that has failed.
     *
     * @var \Blutui\Canvas\Twig\Loader
     */
    protected $loader = [];

    /**
     * Create a new Twig view engine instance.
     *
     * @param \Blutui\Canvas\Engine\Compiler $compiler
     */
    public function __construct(Compiler $compiler, Loader $loader, array $globalData = [])
    {
        parent::__construct($compiler);

        $this->loader = $loader;
        $this->globalData = $globalData;
    }

    /**
     * Get the global data.
     */
    public function getGlobalData(): array
    {
        return $this->globalData;
    }

    /**
     * Set global data sent to the view.
     *
     * @param array $globalData global data
     */
    public function setGlobalData(array $globalData): void
    {
        $this->globalData = $globalData;
    }

    /**
     * Get the evaluated contents of the view.
     *
     * @param string $path full file path to Twig template
     *
     * @throws Error|\ErrorException when unable to load the requested path
     */
    public function get($path, array $data = []): string
    {
        $data = array_merge($this->globalData, $data);
        // Clean up path.
        $path = preg_replace('#/+#', '/', $path);

        foreach ($data as $key => $value) {
            if (in_array($key, $this->blacklist)) {
                $data[$key] = null;
            }
        }

        try {
            $content = $this->compiler->load($path)->render(array_filter($data));
        } catch (Error $ex) {
            $this->handleTwigError($ex);
        }

        return $content;
    }

    /**
     * Handle a TwigError exception.
     *
     * @throws Error|\ErrorException
     */
    protected function handleTwigError(Error $ex)
    {
        $context = $ex->getSourceContext();

        if (null === $context) {
            throw $ex;
        }

        $templateFile = $context->getPath();
        $templateLine = $ex->getTemplateLine();

        if ($templateFile && file_exists($templateFile)) {
            $file = $templateFile;
        } elseif ($templateFile) {
            // Attempt to locate full path to file
            try {
                if ($this->loader instanceof Loader) {
                    // Outside of unit test, we should be able to load the file
                    $file = $this->loader->findTemplate($templateFile);
                }
            } catch (LoaderError $exception) {
                // Unable to load template
            }
        }

        if (isset($file)) {
            $ex = new ErrorException($ex->getMessage(), 0, 1, $file, $templateLine, $ex);
        }

        throw $ex;
    }
}
