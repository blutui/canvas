<?php

namespace Blutui\Canvas\Console;

use Illuminate\Console\Command;

class CleanCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'canvas:clean';

    /**
     * The console command description.
     */
    protected $description = 'Clean Blutui Canvas cache';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $twig = $this->laravel['canvas'];
        $files = $this->laravel['files'];
        $cacheDir = $twig->getCache();

        $files->deleteDirectory($cacheDir);

        if ($files->exists($cacheDir)) {
            $this->error('Blutui Canvas cache failed to be cleaned.');
        } else {
            $this->info('Blutui Canvas cache cleaned.');
        }
    }
}
