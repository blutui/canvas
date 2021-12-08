<?php

namespace Blutui\Canvas\Engine;

use Exception;
use Illuminate\View\Compilers\CompilerInterface;
use InvalidArgumentException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\TemplateWrapper;

class Compiler implements CompilerInterface
{
    /**
     * @var Environment
     */
    protected $twig;

    /**
     * Create a new instance of the Twig compiler.
     */
    public function __construct(Environment $twig)
    {
        $this->twig = $twig;
    }

    /**
     * Returns the instance of Twig used to render the template.
     */
    public function getTwig(): Environment
    {
        return $this->twig;
    }

    /**
     * Twig handles this for us. Here to satisfy interface.
     *
     * {@inheritdoc}
     */
    public function getCompiledPath($path)
    {
        return $this->twig->getCacheFilename($path);
    }

    /**
     * Twig handles this for us. Here to satisfy interface.
     *
     * {@inheritdoc}
     */
    public function isExpired($path)
    {
        $time = filemtime($this->getCompiledPath($path));

        return $this->twig->isTemplateFresh($path, $time);
    }

    /**
     * {@inheritdoc}
     */
    public function compile($path)
    {
        try {
            $this->load($path);
        } catch (Exception $ex) {
            // Unable to compile
            // Try running `php artisan twig:lint`
        }
    }

    /**
     * Compile the view at the given path.
     *
     * @param string $path
     *
     * @throws \InvalidArgumentException
     */
    public function load($path): TemplateWrapper
    {
        // Load template
        try {
            $template = $this->twig->load($path);
        } catch (LoaderError $e) {
            throw new InvalidArgumentException("Error loading $path: " . $e->getMessage(), $e->getCode(), $e);
        }

        return $template;
    }
}
