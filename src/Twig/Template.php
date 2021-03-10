<?php

namespace Blutui\Canvas\Twig;

use Twig\Template as TwigTemplate;

abstract class Template extends TwigTemplate
{
	protected $firedEvents = false;
	protected $name = null;

	public function setFiredEvents($fired = true)
	{
		$this->firedEvents = $fired;
	}
}
