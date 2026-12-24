<?php

namespace Plandalf\SonataPlandalfBundle;

use Sonata\AdminBundle\Event\ConfigureMenuEvent;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class Menu
{
    public function __construct(private AuthorizationCheckerInterface $security)
    {
    }

    public function __invoke(ConfigureMenuEvent $event): void
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            $event->getMenu()->addChild('Plandalf settings', ['route' => 'admin_plandalf'])
                ->setExtra('icon', 'fas fa-shopping-cart');
        }
    }
}
