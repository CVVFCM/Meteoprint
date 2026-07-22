<?php

declare(strict_types=1);

namespace App\Form;

use App\PlaceSearch\PlaceSelection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Uuid as UuidConstraint;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Custom spot creation: a name, a position picked through the same remote autocomplete
 * as the homepage search, and the anonymous visitor id (hidden, filled by Stimulus from
 * localStorage — without JavaScript the form cannot be submitted, which is acceptable
 * since the autocomplete itself needs JavaScript). CSRF stays ON (POST form).
 *
 * @extends AbstractType<array{name?: string|null, place?: string|null, visitorId?: string|null}>
 */
final class CustomSpotType extends AbstractType
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'spot_new.name.label',
                'constraints' => [
                    new NotBlank(message: 'spot_new.name.required'),
                    new Length(max: 100, maxMessage: 'spot_new.name.too_long'),
                ],
            ])
            ->add('place', TextType::class, [
                'label' => 'spot_new.place.label',
                'attr' => ['aria-label' => $this->translator->trans('spot_new.place.label')],
                'autocomplete' => true,
                'autocomplete_url' => $this->urlGenerator->generate('geocode_search'),
                'tom_select_options' => [
                    'create' => false,
                    'maxItems' => 1,
                ],
                'constraints' => [
                    new NotBlank(message: 'spot_new.place.required'),
                    new Regex(pattern: PlaceSelection::VALUE_PATTERN, message: 'spot_new.place.invalid'),
                ],
            ])
            ->add('visitorId', HiddenType::class, [
                'constraints' => [
                    new NotBlank(message: 'spot_new.visitor.required'),
                    new UuidConstraint(message: 'spot_new.visitor.invalid'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => Request::METHOD_POST,
        ]);
    }
}
