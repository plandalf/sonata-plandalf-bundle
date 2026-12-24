<?php

namespace Plandalf\SonataPlandalfBundle\Form;

use Plandalf\SonataPlandalfBundle\{Markup, Shop};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, TextType};
use Symfony\Component\Form\{FormBuilderInterface, FormEvent, FormEvents};
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

abstract class ElementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $timer = 'timer' === static::KIND;
        $buy = 'buy' === static::KIND;
        $choice = static function (string $name, string $label, array $values) use ($builder): void {
            $builder->add($name, ChoiceType::class, [
                'label' => $label, 'choices' => $values, 'placeholder' => false,
                'help' => 'mode' === $name ? Shop::NOTE : null,
                'invalid_message' => 'Invalid '.$label.'. Choose an option from the list.',
                'constraints' => [new Assert\NotBlank(message: 'Missing '.$label.'. Choose an option from the list.')],
            ]);
        };
        if (!$timer) {
            $builder->add('link', TextType::class, [
                'label' => 'Checkout link', 'required' => false, 'help' => 'Paste a Checkout link or enter its slug. Leave it empty to show nothing.',
                'constraints' => [self::slugConstraint(false)],
            ]);
        }
        if ($buy) {
            $builder->add('label', TextType::class, ['label' => 'Button text', 'empty_data' => '', 'required' => false,
                'constraints' => [self::textConstraint()]]);
            $choice('frame', 'Opens as', ['Centred box' => 'modal', 'Panel from the side' => 'slideout', 'Sheet from the bottom' => 'bottom', 'Full screen' => 'fullscreen']);
            $choice('size', 'Checkout size', ['Standard' => 'standard', 'Compact' => 'compact', 'Wide' => 'wide', 'Full screen' => 'fullscreen']);
        }
        if ($timer || $buy) {
            $builder->add('timer', TextType::class, [
                'label' => 'Timer slug', 'required' => false, 'help' => 'Deadline timers need your shop’s own Plandalf host.'.($timer ? ' Leave it empty to show nothing.' : ''),
                'constraints' => [self::slugConstraint(true)],
            ]);
        }
        if ($timer) {
            $choice('frame', 'Shows as', ['In the page' => 'inline', 'Floating bar' => 'bar', 'Strip at the top of the page' => 'banner']);
        }
        if ($buy) {
            $choice('align', 'Alignment', ['Left' => 'left', 'Centre' => 'center', 'Right' => 'right']);
            $builder->add('css', TextType::class, ['label' => 'CSS class', 'required' => false,
                'help' => 'The starter style is used until you enter your own class.']);
        }
        if (!$timer) {
            $choice('mode', 'Mode', ['Site default' => 'default', 'Live' => 'live', 'Test' => 'test']);
        }
        $key = $timer ? 'timer' : 'link';
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event) use ($key): void {
            if ('' === trim((string) ($event->getData()[$key] ?? ''))) {
                $event->setData(null);
            }
        });
        if ($buy) {
            $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
                $event->setData(($event->getData() ?? []) + ['label' => 'Buy now', 'css' => 'plandalf-buy']);
            });
        }
    }

    private static function slugConstraint(bool $timer): Assert\Callback
    {
        return new Assert\Callback(static function ($value, ExecutionContextInterface $context) use ($timer): void {
            if ('' === trim((string) $value)) {
                return;
            }
            if ('' === Markup::slug($value, $timer)) {
                $context->addViolation($timer ? 'Invalid Timer slug. Enter a slug like spring-sale.' : 'Invalid Checkout link. Paste a link or enter a slug like spring-sale.');
            }
        });
    }

    private static function textConstraint(): Assert\Callback
    {
        return new Assert\Callback(static function ($value, ExecutionContextInterface $context): void {
            $link = $context->getObject()?->getParent()?->get('link')->getData();
            if ('' === trim((string) $value) && '' !== trim((string) $link)) {
                $context->addViolation('Missing Button text. Enter Buy now or another label.');
            }
        });
    }
}
