<?php

namespace Blutui\Canvas\Console;

use Illuminate\Console\Command;

class CanvasCommand extends Command
{
	/**
	 * The name and signature of the console command.
	 *
	 * @var string
	 */
	protected $signature = 'canvas:info';

	/**
	 * The console command description.
	 *
	 * @var string
	 */
	protected $description = 'Get information about Blutui Canvas';

	/**
	 * Execute the console command.
	 *
	 * @return void
	 */
	public function handle()
	{
		$this->line('<info>Canvas</info>');
	}
}
