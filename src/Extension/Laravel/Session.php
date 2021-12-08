<?php

namespace Blutui\Canvas\Extension\Laravel;

use Illuminate\Session\Store;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class Session extends AbstractExtension
{
    /**
     * @var \Illuminate\Session\Store
     */
    protected $session;

    /**
     * Create a new session extension.
     *
     * @param \Illuminate\Session\Store
     */
    public function __construct(Store $session)
    {
        $this->session = $session;
    }

    /**
     * {@inheritdoc}
     */
    public function getFunctions()
    {
        return [
            new TwigFunction('csrf_token', [$this->session, 'token'], ['is_safe' => ['html']]),
            new TwigFunction('csrf_field', 'csrf_field', ['is_safe' => ['html']]),
        ];
    }
}
