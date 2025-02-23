<?php

namespace Blutui\Canvas\Engine;

use Exception;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\CompilerInterface;
use InvalidArgumentException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\TemplateWrapper;

class Compiler implements CompilerInterface
{
    /**
     * The Twig Environment instance.
     *
     * @var Environment
     */
    protected $twig;

    /**
     * The filesystem instance.
     *
     * @var Filesystem
     */
    protected $files;

    /**
     * The file currently being compiled.
     *
     * @var string
     */
    protected $path;

    /**
     * Create a new instance of the Twig compiler.
     */
    public function __construct(Environment $twig, Filesystem $files)
    {
        $this->twig = $twig;
        $this->files = $files;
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
        return $this->twig->getCache(false)->generateKey($path, $this->twig->getTemplateClass($path));
    }

    /**
     * Twig handles this for us. Here to satisfy interface.
     *
     * {@inheritdoc}
     */
    public function isExpired($path)
    {
        $compiled = $this->getCompiledPath($path);

        if (! $this->files->exists($compiled)) {
            return true;
        }

        $time = filemtime($compiled);

        return $this->twig->isTemplateFresh($path, $time);
    }

    /**
     * Compile the view at the given path.
     *
     * @param  string|null  $path
     * @return void
     */
    public function compile($path = null)
    {
        if ($path) {
            $this->setPath($path);
        }

        try {
            $this->load($this->getPath());
        } catch (Exception $ex) {
            // Unable to compile
            // Try running `php artisan twig:lint`
        }
    }

    /**
     * Get the path currently being compiled.
     *
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }

    /**
     * Set the path currently being compiled.
     *
     * @param string $path
     * @return void
     */
    public function setPath($path)
    {
        $this->path = $path;
    }

    /**
     * Compile the view at the given path.
     *
     * @param string $path
     *
     * @throws InvalidArgumentException
     */
    public function load($path): TemplateWrapper
    {
        // Load template
        try {
            $template = $this->twig->load($path);
        } catch (LoaderError $e) {
            throw new InvalidArgumentException($e->getMessage(), $e->getCode(), $e);
        }

        return $template;
    }
}
