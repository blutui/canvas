<?php

namespace Blutui\Canvas\Engine;

use Blutui\Canvas\Twig\Loader;
use ErrorException;
use Illuminate\View\Engines\CompilerEngine;
use Twig\Error\Error;
use Twig\Error\LoaderError;

class Twig extends CompilerEngine
{
	/**
	 * Data that is passed to all templates.
	 *
	 * @var array
	 */
	protected $globalData = [];

	/**
	 * Used to find the file that has failed.
	 *
	 * @var \TwigBridge\Twig\Loader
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
	 *
	 * @return array
	 */
	public function getGlobalData()
	{
		return $this->globalData;
	}

	/**
	 * Set global data sent to the view.
	 *
	 * @param array $globalData global data
	 *
	 * @return void
	 */
	public function setGlobalData(array $globalData)
	{
		$this->globalData = $globalData;
	}

	/**
	 * Get the evaluated contents of the view.
	 *
	 * @param string $path full file path to Twig template
	 *
	 * @throws Error|\ErrorException when unable to load the requested path
	 *
	 * @return string
	 */
	public function get($path, array $data = [])
	{
		$data = array_merge($this->globalData, $data);

		try {
			$content = $this->compiler->load($path)->render($data);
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
			try {
				$file = $this->loader->findTemplate($templateFile);
			} catch (LoaderError $exception) {
				// Unable to load
			}
		}

		if (isset($file)) {
			$ex = new ErrorException($ex->getMessage(), 0, 1, $file, $templateLine, $ex);
		}

		throw $ex;
	}
}
