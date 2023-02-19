<?php

use Blutui\Canvas\CanvasServiceProvider;
use Blutui\Canvas\Engine\Compiler;
use Blutui\Canvas\Engine\Twig;

it('binds the compiler to the container', function () {
    $app = app();

    (new CanvasServiceProvider($app))->register();

    expect($app->get('canvas.compiler'))->toBeInstanceOf(Compiler::class);
});

it('bind the compiler engine to the container', function () {
    $app = app();

    (new CanvasServiceProvider($app))->register();

    expect($app->get('canvas.engine'))->toBeInstanceOf(Twig::class);
});

it('registers Canvas file extensions', function () {
    $app = app();

    (new CanvasServiceProvider($app))->register();

    expect($app->get('view')->getExtensions())->toHaveKeys(['canvas', 'html'])
        ->canvas->toBe('canvas')
        ->html->toBe('canvas');
});

it('provides', function () {
    $app = app();

    $provides = (new CanvasServiceProvider($app))->provides();

    expect($provides)->toBe([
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
    ]);
});
