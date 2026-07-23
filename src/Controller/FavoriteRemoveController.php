<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\FavoriteRepository;
use App\Repository\SpotRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Un-stars a spot for an anonymous visitor (idempotent). No CSRF: no ambient
 * credential (see FavoriteListController), and HTML forms cannot emit DELETE.
 */
final readonly class FavoriteRemoveController
{
    public function __construct(
        private SpotRepository $spots,
        private FavoriteRepository $favorites,
    ) {
    }

    #[Route(
        '/api/favorites/{slug}',
        name: 'favorite_remove',
        requirements: ['slug' => '[a-z0-9][a-z0-9-]*'],
        methods: [Request::METHOD_DELETE],
    )]
    public function __invoke(Request $request, string $slug): JsonResponse
    {
        $visitor = $request->query->getString('visitor');
        if (!Uuid::isValid($visitor)) {
            return $this->respond(['error' => 'invalid_visitor'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $spot = $this->spots->findOneBySlug($slug);
        if (null !== $spot) {
            $favorite = $this->favorites->findOneByVisitorAndSpot(Uuid::fromString($visitor), $spot);
            if (null !== $favorite) {
                $this->favorites->remove($favorite);
            }
        }

        return $this->respond([], JsonResponse::HTTP_NO_CONTENT);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function respond(array $payload, int $status): JsonResponse
    {
        $response = new JsonResponse($payload, $status);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
