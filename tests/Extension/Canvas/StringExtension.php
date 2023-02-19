<?php

use Blutui\Canvas\Canvas;
use Blutui\Canvas\Extension\Canvas\StringExtension;
use function Pest\Laravel\mock;
use Twig\Loader\LoaderInterface;

test('estimatedReadingTime', function () {
    /** @var \Twig\Loader\LoaderInterface|\Mockery\MockInterface $loader */
    $loader = mock(LoaderInterface::class);

    $twig = new Canvas($loader);
    $twig->addExtension(new StringExtension);
});
