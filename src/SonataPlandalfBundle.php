<?php

namespace Plandalf\SonataPlandalfBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class SonataPlandalfBundle extends AbstractBundle
{
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->set(Shop::class)->args(['%kernel.project_dir%/var/plandalf.json']);
        $services->set(Storefront::class)->args([service(Shop::class), service('request_stack')])->tag('twig.extension');
        $services->set(SettingsController::class)->public()->autowire()->autoconfigure()
            ->args([service(Shop::class)])->tag('controller.service_arguments');
        $services->set(Menu::class)->autowire()->tag('kernel.event_listener', [
            'event' => \Sonata\AdminBundle\Event\ConfigureMenuEvent::SIDEBAR,
        ]);
        foreach ([Form\BuyType::class, Form\CheckoutType::class, Form\TimerType::class] as $type) {
            $services->set($type)->tag('form.type');
        }
    }
}
