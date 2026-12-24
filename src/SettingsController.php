<?php

namespace Plandalf\SonataPlandalfBundle;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\{CheckboxType, ChoiceType, TextType};
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[IsGranted('ROLE_ADMIN')]
final class SettingsController extends AbstractController
{
    public function __construct(private Shop $shop)
    {
    }

    #[Route('/plandalf', name: 'admin_plandalf', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $message = 'Invalid Plandalf host. Enter a subdomain like shop.plandalf.dev without https://.';
        $form = $this->createFormBuilder($this->shop->read(), ['csrf_protection' => true])
            ->add('host', TextType::class, [
                'label' => 'Plandalf host',
                'help' => 'Deadline timers need your shop’s own Plandalf host.',
                'constraints' => [new Assert\Sequentially([
                    new Assert\NotBlank(message: $message), new Assert\Length(max: 253, maxMessage: $message),
                    new Assert\Regex(pattern: Markup::HOST, message: $message),
                ])],
            ])
            ->add('mode', ChoiceType::class, ['label' => 'Mode', 'help' => Shop::NOTE,
                'choices' => ['Live' => 'live', 'Test' => 'test'], 'constraints' => [new Assert\NotBlank(message: 'Missing Mode. Choose Live or Test.')]])
            ->add('load_on_every_page', CheckboxType::class, ['label' => 'Load on every page', 'required' => false])
            ->getForm()->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->shop->save($form->getData());

            return $this->redirect($request->getRequestUri(), 303);
        }

        return $this->render('@SonataPlandalf/settings.html.twig', ['form' => $form->createView()],
            new Response('', $form->isSubmitted() ? 422 : 200));
    }
}
