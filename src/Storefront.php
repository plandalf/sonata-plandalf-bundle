<?php

namespace Plandalf\SonataPlandalfBundle;

use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class Storefront extends AbstractExtension
{
    public function __construct(private Shop $shop, private RequestStack $requests)
    {
    }

    public function getFunctions(): array
    {
        $functions = [];
        foreach (['buy', 'checkout', 'timer'] as $type) {
            $functions[] = new TwigFunction('plandalf_'.$type, fn (?array $value = null) => $this->element($type, $value), ['is_safe' => ['html']]);
        }
        $functions[] = new TwigFunction('plandalf_scripts', $this->scripts(...), ['is_safe' => ['html']]);

        return $functions;
    }

    public function element(string $type, ?array $value): string
    {
        if (!$value) {
            return '';
        }
        try {
            $html = (new Markup($this->shop->read()))->render($type, $value);
        } catch (\InvalidArgumentException $e) {
            error_log($e->getMessage());

            return '';
        }
        if ('' !== $html) {
            $this->requests->getMainRequest()?->attributes->set('_plandalf_used', true);
        }

        return $html;
    }

    public function scripts(?string $nonce = null): string
    {
        $state = $this->requests->getMainRequest()?->attributes;
        $config = $this->shop->read();
        if (!$state || $state->get('_plandalf_sent') || (!$state->get('_plandalf_used') && !$config['load_on_every_page'])) {
            return '';
        }
        try {
            $script = (new Markup($config))->script($nonce);
        } catch (\InvalidArgumentException $e) {
            error_log($e->getMessage());

            return '';
        }
        $state->set('_plandalf_sent', true);

        return $script;
    }
}
