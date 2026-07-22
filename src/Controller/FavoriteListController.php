<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Favorite;
use App\Repository\FavoriteRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Lists the favorites of an anonymous visitor (browser-generated UUID, sent explicitly).
 *
 * No CSRF: the API carries no ambient credential — authorization is the visitor UUID
 * itself, which lives in origin-scoped localStorage and never in a cookie, so a
 * cross-site request cannot act on someone else's behalf.
 */
final readonly class FavoriteListController
{
    public function __construct(
        private FavoriteRepository $favorites,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[Route('/api/favorites', name: 'favorites_list', methods: [Request::METHOD_GET])]
    public function __invoke(Request $request): JsonResponse
    {
        $visitor = $request->query->getString('visitor');
        if (!Uuid::isValid($visitor)) {
            return $this->respond(['error' => 'invalid_visitor'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $visitorId = Uuid::fromString($visitor);

        $favorites = array_map(
            fn (Favorite $favorite): array => [
                'slug' => $favorite->spot->slug,
                'name' => $favorite->spot->name,
                'type' => $favorite->spot->type->value,
                'custom' => $favorite->spot->isCustom(),
                'deletable' => $favorite->spot->isCustom() && null !== $favorite->spot->createdBy && $favorite->spot->createdBy->equals($visitorId),
                'url' => $this->urlGenerator->generate('forecast_spot', ['slug' => $favorite->spot->slug]),
                'hoursUrl' => $this->urlGenerator->generate('forecast_spot_hours', ['slug' => $favorite->spot->slug]),
            ],
            $this->favorites->findByVisitor($visitorId),
        );

        return $this->respond(['favorites' => $favorites], JsonResponse::HTTP_OK);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function respond(array $payload, int $status): JsonResponse
    {
        $response = new JsonResponse($payload, $status);
        // Personal data: never let Souin or any intermediary cache it.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
