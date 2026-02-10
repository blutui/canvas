<?php

namespace Blutui\Canvas;

use Blutui\Canvas\Engine\Compiler;
use Blutui\Canvas\Engine\Twig;
use Blutui\Canvas\Twig\Loader;
use Exception;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Twig\Environment;
use Twig\Extension\DebugExtension;
use Twig\Extension\ExtensionInterface;
use Twig\Lexer;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Runtime\EscaperRuntime;

class CanvasServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerExtension();
        $this->registerDynamicRoutes();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/canvas.php' => config_path('canvas.php'),
                'canvas-config',
            ]);

            $this->commands([
                Console\CleanCommand::class,
                Console\InfoCommand::class,
            ]);
        }
    }

    /**
     * Register dynamic routes based on Next.js-style template patterns.
     */
    protected function registerDynamicRoutes(): void
    {
        $templateDir = base_path('resources/views');
        if (!is_dir($templateDir)) {
            return;
        }

        $files = glob($templateDir . '/**/*[[]*[]]*.html'); // matches files with brackets in name
        foreach ($files as $file) {
            $filename = basename($file);
            $pattern = preg_replace('/\.html$/', '', $filename);
            $parsed = \Blutui\Canvas\Engine\RoutePatternParser::parse($filename);
            $routePattern = $parsed['laravel'];
            $param = $parsed['param'];
            $isCatchAll = $parsed['catchAll'];
            $isOptional = $parsed['optional'];

            // Register route with Laravel
            \Illuminate\Support\Facades\Route::get($routePattern, function (...$args) use ($file, $param, $isCatchAll, $isOptional) {
                $viewName = str_replace('.html', '', $file);
                if ($isCatchAll || $isOptional) {
                    // Pass all segments as array
                    return view($viewName, [$param => $args]);
                } else {
                    // Single segment
                    return view($viewName, [$param => $args[0] ?? null]);
                }
            });
        }
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/canvas.php', 'canvas');

        $this->registerOptions();
        $this->registerLoaders();
        $this->registerEngine();
    }

    /**
     * Register the Twig extension in the Laravel View component.
     */
    protected function registerExtension(): void
    {
        $extensions = config('canvas.canvas.extensions');
        $extensions = is_array($extensions) ? $extensions : [$extensions];

        foreach ($extensions as $extension) {
            $this->app['view']->addExtension(
                $extension,
                'canvas',
                function () {
                    return $this->app['canvas.engine'];
                }
            );
        }
    }

    /**
     * Register Twig config option bindings.
     */
    protected function registerOptions(): void
    {
        $this->app->bindIf('canvas.options', function () {
            $options = $this->app['config']->get('canvas.canvas.environment', []);

            // Check whether we have the patch set
            if (! isset($options['cache']) || is_null($options['cache'])) {
                // No cache path set for Twig, lets set to the Laravel views storage folder.
                $options['cache'] = storage_path('framework/views/canvas');
            }

            return $options;
        });

        $this->app->bindIf('canvas.extensions', function () {
            $load = $this->app['config']->get('canvas.extensions.enabled', []);

            // is debug enabled? If so enable debug extension.
            $options = $this->app['canvas.options'];
            $isDebug = (bool) (isset($options['debug'])) ? $options['debug'] : false;

            if ($isDebug) {
                array_unshift($load, DebugExtension::class);
            }

            return $load;
        });

        $this->app->bindIf('canvas.lexer', function () {
            return null;
        });
    }

    /**
     * Register Twig loader bindings.
     */
    protected function registerLoaders(): void
    {
        $this->app->bindIf('canvas.templates', function () {
            return [];
        });

        $this->app->bindIf('canvas.loader.array', function ($app) {
            return new ArrayLoader($app['canvas.templates']);
        });

        $this->app->bindIf('canvas.loader.viewfinder', function () {
            return new Loader(
                $this->app['files'],
                $this->app['view']->getFinder(),
                config('canvas.canvas.extensions')
            );
        });

        $this->app->bindIf('canvas.loader', function () {
            return new ChainLoader([
                $this->app['canvas.loader.array'],
                $this->app['canvas.loader.viewfinder'],
            ]);
        }, true);
    }

    /**
     * Register Twig engine bindings.
     */
    protected function registerEngine(): void
    {
        $this->app->bindIf('canvas', function () {
            $extensions = $this->app['canvas.extensions'];
            $lexer = $this->app['canvas.lexer'];
            $canvas = new Canvas(
                $this->app['canvas.loader'],
                $this->app['canvas.options'],
                $this->app
            );

            foreach ($this->app['config']->get('canvas.canvas.safe_classes', []) as $safeClass => $strategy) {
                $canvas->getRuntime(EscaperRuntime::class)->addSafeClass($safeClass, $strategy);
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
                    $extension = $extension($this->app, $canvas);
                } elseif (! is_a($extension, ExtensionInterface::class)) {
                    throw new InvalidArgumentException('Incorrect extension type');
                }

                $canvas->addExtension($extension);
            }

            if (is_a($lexer, Lexer::class)) {
                $canvas->setLexer($lexer);
            }

            return $canvas;
        }, true);

        $this->app->alias('canvas', Environment::class);
        $this->app->alias('canvas', Canvas::class);

        $this->app->bindIf('canvas.compiler', function () {
            return new Compiler($this->app['canvas']);
        });

        $this->app->bindIf('canvas.engine', function () {
            return new Twig(
                $this->app['canvas.compiler'],
                $this->app['canvas.loader.viewfinder'],
                $this->app['config']->get('canvas.canvas.globals', [])
            );
        });
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            'canvas.options',
            'canvas.extensions',
            'canvas.lexer',
            'canvas.templates',
            'canvas.loader.array',
            'canvas.loader.viewfinder',
            'canvas.loader',
            'canvas',
            'canvas.compiler',
            'canvas.engine',
        ];
    }
}
