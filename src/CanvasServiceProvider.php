<?php

namespace Blutui\Canvas;

use Blutui\Canvas\Engine\Compiler;
use Blutui\Canvas\Engine\Environment;
use Blutui\Canvas\Engine\Twig;
use Blutui\Canvas\Twig\Loader;
use Exception;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Twig\Extension\DebugExtension;
use Twig\Extension\EscaperExtension;
use Twig\Extension\ExtensionInterface;
use Twig\Lexer;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

class CanvasServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/canvas.php', 'canvas');

        $this->registerOptions();
        $this->registerLoaders();
        $this->registerEngine();

        $this->commands([
            Console\CleanCommand::class,
            Console\InfoCommand::class,
        ]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->configurePublishing();
        $this->registerExtension();
    }

    /**
     * Configure the publishable resources offered by the package.
     */
    protected function configurePublishing(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/canvas.php' => config_path('canvas.php'),
            ], 'config');
        }
    }

    /**
     * Register the Twig extension in the Laravel View component.
     */
    protected function registerExtension(): void
    {
        $this->app['view']->addExtension(
            $this->app['twig.extension'],
            'twig',
            function () {
                return $this->app['twig.engine'];
            }
        );
    }

    /**
     * Register Twig config option bindings.
     */
    protected function registerOptions(): void
    {
        $this->app->bindIf('twig.extension', function () {
            return $this->app['config']->get('canvas.twig.extension');
        });

        $this->app->bindIf('twig.options', function () {
            $options = $this->app['config']->get('canvas.twig.environment', []);

            // Check whether we have the patch set
            if (! isset($options['cache']) || is_null($options['cache'])) {
                // No cache path set for Twig, lets set to the Laravel views storage folder.
                $options['cache'] = storage_path('framework/views/twig');
            }

            return $options;
        });

        $this->app->bindIf('twig.extensions', function () {
            $load = $this->app['config']->get('canvas.extensions.enabled', []);

            // is debug enabled? If so enable debug extension.
            $options = $this->app['twig.options'];
            $isDebug = (bool) (isset($options['debug'])) ? $options['debug'] : false;

            if ($isDebug) {
                array_unshift($load, DebugExtension::class);
            }

            return $load;
        });

        $this->app->bindIf('twig.lexer', function () {
            return null;
        });
    }

    /**
     * Register Twig loader bindings.
     */
    protected function registerLoaders(): void
    {
        $this->app->bindIf('twig.templates', function () {
            return [];
        });

        $this->app->bindIf('twig.loader.array', function ($app) {
            return new ArrayLoader($app['twig.templates']);
        });

        $this->app->bindIf('twig.loader.viewfinder', function () {
            return new Loader(
                $this->app['files'],
                $this->app['view']->getFinder(),
                $this->app['twig.extension']
            );
        });

        $this->app->bindIf('twig.loader', function () {
            return new ChainLoader([
                $this->app['twig.loader.array'],
                $this->app['twig.loader.viewfinder'],
            ]);
        }, true);
    }

    /**
     * Register Twig engine bindings.
     */
    protected function registerEngine(): void
    {
        $this->app->bindIf('twig', function () {
            $extensions = $this->app['twig.extensions'];
            $lexer = $this->app['twig.lexer'];
            $twig = new Canvas(
                $this->app['twig.loader'],
                $this->app['twig.options'],
                $this->app
            );

            foreach ($this->app['config']->get('canvas.twig.safe_classes', []) as $safeClass => $strategy) {
                /** @var \Twig\Extension\EscaperExtension $escaperExtension */
                $escaperExtension = $twig->getExtension(EscaperExtension::class);
                $escaperExtension->addSafeClass($safeClass, $strategy);
            }

            // Instantiate and add extensions
            foreach ($extensions as $extension) {
                // Get an instance of the extension
                // Support for string, closure and an object
                if (is_string($extension)) {
                    try {
                        $extension = $this->app->make($extension);
                    } catch (Exception $e) {
                        throw new InvalidArgumentException("Cannot instantiate Twig extension '$extension': " . $e->getMessage());
                    }
                } elseif (is_callable($extension)) {
                    $extension = $extension($this->app, $twig);
                } elseif (! is_a($extension, ExtensionInterface::class)) {
                    throw new InvalidArgumentException('Incorrect extension type');
                }

                $twig->addExtension($extension);
            }

            if (is_a($lexer, Lexer::class)) {
                $twig->setLexer($lexer);
            }

            return $twig;
        }, true);

        $this->app->alias('twig', Environment::class);
        $this->app->alias('twig', Canvas::class);

        $this->app->bindIf('twig.compiler', function () {
            return new Compiler($this->app['twig']);
        });

        $this->app->bindIf('twig.engine', function () {
            return new Twig(
                $this->app['twig.compiler'],
                $this->app['twig.loader.viewfinder'],
                $this->app['config']->get('canvas.twig.globals', [])
            );
        });
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            'twig.extension',
            'twig.options',
            'twig.extensions',
            'twig.lexer',
            'twig.templates',
            'twig.loader.array',
            'twig.loader.viewfinder',
            'twig.loader',
            'twig',
            'twig.compiler',
            'twig.engine',
        ];
    }
}
