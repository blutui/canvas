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
	 * @var \Illuminate\Filesystem\Filesystem
	 */
	protected $files;

	/**
	 * @var \Illuminate\View\ViewFinderInterface
	 */
	protected $finder;

	/**
	 * @var string twig file extension
	 */
	protected $extension;

	/**
	 * @var array template lookup cache
	 */
	protected $cache = [];

	public function __construct(Filesystem $files, ViewFinderInterface $finder, $extension = 'twig')
	{
		$this->files = $files;
		$this->finder = $finder;
		$this->extension = $extension;
	}

	public function findTemplate($name)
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

	protected function normalizeName($name)
	{
		if ($this->files->extension($name) === $this->extension) {
			$name = substr($name, 0, -(strlen($this->extension) + 1));
		}

		return $name;
	}

	public function exists(string $name)
	{
		try {
			$this->findTemplate($name);
		} catch (LoaderError $exception) {
			return false;
		}

		return true;
	}

	public function getSourceContext(string $name): \Twig\Source
	{
		$path = $this->findTemplate($name);

		return new Source($this->files->get($path), $name, $path);
	}

	public function getCacheKey(string $name): string
	{
		return $this->findTemplate($name);
	}

	public function isFresh(string $name, int $time): bool
	{
		return $this->files->lastModified($this->findTemplate($name)) <= $time;
	}
}
