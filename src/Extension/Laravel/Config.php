<?php

namespace Blutui\Canvas\Extension\Laravel;

use Illuminate\Config\Repository as ConfigRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Config extends AbstractExtension
{
	/**
	 * @var \Illuminate\Config\Repository
	 */
	protected $config;

	/**
	 * Create a new config extension.
	 *
	 * @param \Illuminate\Config\Repository
	 */
	public function __construct(ConfigRepository $config)
	{
		$this->config = $config;
	}

	public function getFunctions()
	{
		return [
			new TwigFunction('config', [$this->config, 'get']),
		];
	}
}
