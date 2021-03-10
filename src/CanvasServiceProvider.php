<?php

namespace Blutui\Canvas;

use Exception;
use Illuminate\View\ViewServiceProvider;
use InvalidArgumentException;
use Twig\Environment;
use Twig\Extension\DebugExtension;
use Twig\Extension\ExtensionInterface;
use Twig\Lexer;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

class CanvasServiceProvider extends ViewServiceProvider
{
	/**
	 * Register services.
	 *
	 * @return void
	 */
	public function register()
	{
		$this->registerOptions();
		$this->registerLoaders();
		$this->registerEngine();
	}

	/**
	 * Bootstrap services.
	 *
	 * @return void
	 */
	public function boot()
	{
		$this->mergeConfigFrom(__DIR__ . '/../config/canvas.php', 'canvas');
		$this->registerExtension();

		if ($this->app->runningInConsole()) {
			$this->publishes([
				__DIR__ . '/../config/canvas.php' => config_path('canvas.php'),
			], 'canvas-config');

			$this->commands([
				Console\CanvasCommand::class,
			]);
		}
	}

	protected function registerExtension()
	{
		$this->app['view']->addExtension(
			$this->app['twig.extension'],
			'twig',
			function () {
				return $this->app['twig.engine'];
			}
		);
	}

	protected function registerOptions()
	{
		$this->app->bindIf('twig.extension', function () {
			return $this->app['config']->get('canvas.twig.extension');
		});

		$this->app->bindIf('twig.options', function () {
			$options = $this->app['config']->get('canvas.twig.environment', []);

			if (!isset($options['cache']) || is_null($options['cache'])) {
				$options['cache'] = storage_path('framework/views/twig');
			}

			return $options;
		});

		$this->app->bindIf('twig.extensions', function () {
			$load = $this->app['config']->get('canvas.extensions.enabled', []);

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

	protected function registerLoaders()
	{
		$this->app->bindIf('twig.templates', function () {
			return [];
		});

		$this->app->bindIf('twig.loader.array', function ($app) {
			return new ArrayLoader($app['twig.templates']);
		});

		$this->app->bindIf('twig.loader.viewfinder', function () {
			return new Twig\Loader(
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

	protected function registerEngine()
	{
		$this->app->bindIf('twig', function () {
			$extensions = $this->app['twig.extensions'];
			$lexer = $this->app['twig.lexer'];
			$twig = new Canvas(
				$this->app['twig.loader'],
				$this->app['twig.options'],
				$this->app
			);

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
				} elseif (!is_a($extension, ExtensionInterface::class)) {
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
			return new Engine\Compiler($this->app['twig']);
		});

		$this->app->bindIf('twig.engine', function () {
			return new Engine\Twig(
				$this->app['twig.compiler'],
				$this->app['twig.loader.viewfinder'],
				$this->app['config']->get('canvas.twig.globals', [])
			);
		});
	}

	public function provides()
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
