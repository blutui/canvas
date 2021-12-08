<?php

namespace Blutui\Canvas\Console;

use Blutui\Canvas\Canvas;
use Illuminate\Console\Command;
use Twig\Environment;

class InfoCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'canvas:info';

    /**
     * The console command description.
     */
    protected $description = 'Get information about Blutui Canvas';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->line('<info>Twig</info> version <comment>' . Environment::VERSION . '</comment>');
        $this->line('<info>Canvas</info> version <comment>' . Canvas::CANVAS_VERSION . '</comment>');
    }
}
