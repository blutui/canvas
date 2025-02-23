<?php

namespace Blutui\Canvas\Twig;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\ViewFinderInterface;
use InvalidArgumentException;
use Twig\Error\LoaderError;
use Twig\Loader\LoaderInterface;
use Twig\Source;

class Loader implements LoaderInterface
{
    /**
     * @var Filesystem
     */
    protected $files;

    /**
     * @var ViewFinderInterface
     */
    protected $finder;

    /**
     * @var array twig file extension
     */
    protected $extensions;

    /**
     * @var array template lookup cache
     */
    protected $cache = [];

    /**
     * Create a new Canvas Loader instance.
     */
    public function __construct(Filesystem $files, ViewFinderInterface $finder, array $extensions = ['canvas'])
    {
        $this->files = $files;
        $this->finder = $finder;
        $this->extensions = $extensions;
    }

    /**
     * Return path to template without the need for the extension.
     */
    public function findTemplate(string $name): string
    {
        if ($this->files->exists($name)) {
            return $name;
        }

        $name = $this->normalizeName($name);

        if (isset($this->cache[$name])) {
            return $this->cache[$name];
        }

        try {
            $this->cache[$name] = $this->finder->find($name);
        } catch (InvalidArgumentException $ex) {
            throw new LoaderError($ex->getMessage());
        }

        return $this->cache[$name];
    }

    /**
     * Normalise the Twig template name to a name the ViewFinder can use.
     */
    protected function normalizeName(string $name): string
    {
        foreach ($this->extensions as $extension) {
            if ($this->files->extension($name) === $extension) {
                $name = substr($name, 0, -(strlen($extension) + 1));
            }
        }

        $name = ltrim($name, '/');

        return $name;
    }

    /**
     * {@inheritdoc}
     */
    public function exists(string $name): bool
    {
        try {
            $this->findTemplate($name);
        } catch (LoaderError $exception) {
            return false;
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function getSourceContext(string $name): Source
    {
        /** @var \Illuminate\View\FileViewFinder $finder */
        $finder = $this->finder;

        $path = preg_replace('#/+#', '/', $this->findTemplate($name));

        // $name = str_replace($finder->getPaths(), '', $path);
        // $name = ltrim($name, '/');
        // $name = str_replace('.canvas', '', $name);
        // $name = str_replace('.html', '', $name);
        // $name = str_replace('/', '.', $name);

        return new Source($this->files->get($path), $name, $path);
    }

    /**
     * {@inheritdoc}
     */
    public function getCacheKey(string $name): string
    {
        return $this->findTemplate($name);
    }

    /**
     * {@inheritdoc}
     */
    public function isFresh(string $name, int $time): bool
    {
        return $this->files->lastModified($this->findTemplate($name)) <= $time;
    }
}
