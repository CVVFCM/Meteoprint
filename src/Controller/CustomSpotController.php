<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Favorite;
use App\Entity\Spot;
use App\Entity\SpotType;
use App\Form\CustomSpotType;
use App\PlaceSearch\PlaceSelection;
use App\Repository\FavoriteRepository;
use App\Repository\SpotRepository;
use App\Slug\SlugGenerator;
use App\ValueObject\Geo;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * Custom spot creation page. A custom spot is private to its creator: excluded from the
 * sitemap, search and department listings, noindex, auto-favorited on creation. If the
 * visitor picks an existing saved spot instead of coordinates, it is simply favorited.
 */
final readonly class CustomSpotController
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private Environment $twig,
        private UrlGeneratorInterface $urlGenerator,
        private SpotRepository $spots,
        private FavoriteRepository $favorites,
        private SlugGenerator $slugGenerator,
        private ClockInterface $clock,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/spots/nouveau', name: 'spot_new', methods: [Request::METHOD_GET, Request::METHOD_POST])]
    public function __invoke(Request $request): Response
    {
        $form = $this->formFactory->create(CustomSpotType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $response = $this->handleSubmission($form);
            if (null !== $response) {
                return $response;
            }
        }

        $status = $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK;

        return new Response($this->twig->render('spot_new/index.html.twig', [
            'form' => $form->createView(),
        ]), $status);
    }

    /**
     * @param FormInterface<array{name?: string|null, place?: string|null, visitorId?: string|null}|null> $form
     */
    private function handleSubmission(FormInterface $form): ?Response
    {
        /** @var array{name: string, place: string, visitorId: string} $data */
        $data = $form->getData();
        $visitorId = Uuid::fromString($data['visitorId']);

        if (PlaceSelection::isSpot($data['place'])) {
            $spot = $this->spots->findOneBySlug(PlaceSelection::spotSlug($data['place']));
            // A foreign custom spot behaves like a missing one — never confirmed.
            if (null === $spot || ($spot->isCustom() && (null === $spot->createdBy || !$spot->createdBy->equals($visitorId)))) {
                $form->get('place')->addError(new FormError(
                    $this->translator->trans('spot_new.place.unknown_spot', domain: 'validators'),
                ));

                return null;
            }
        } else {
            $coordinates = PlaceSelection::coordinates($data['place']);
            // Same 2-decimal grid as everywhere else (forecast cache/topic keys).
            $spot = Spot::create(
                $data['name'],
                $this->slugGenerator->generate($data['name'], fn (string $candidate): bool => null !== $this->spots->findOneBySlug($candidate)),
                new Geo(round($coordinates['latitude'], 2), round($coordinates['longitude'], 2)),
                SpotType::CUSTOM,
                createdBy: $visitorId,
            );
            $this->spots->save($spot, false);
        }

        if (null === $this->favorites->findOneByVisitorAndSpot($visitorId, $spot)) {
            $this->favorites->save(Favorite::create($visitorId, $spot, $this->clock->now()), false);
        }
        $this->spots->save($spot);

        return new RedirectResponse($this->urlGenerator->generate('forecast_spot', ['slug' => $spot->slug]));
    }
}
