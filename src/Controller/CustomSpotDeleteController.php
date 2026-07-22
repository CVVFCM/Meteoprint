<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\SpotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Deletes a visitor's own custom spot (favorites cascade at the database level).
 * Only CUSTOM spots are deletable, and only by their creator. No CSRF: no ambient
 * credential (see FavoriteListController), and HTML forms cannot emit DELETE.
 */
final readonly class CustomSpotDeleteController
{
    public function __construct(
        private SpotRepository $spots,
        private EntityManagerInterface $em,
    ) {
    }

    #[Route(
        '/api/spots/{slug}',
        name: 'custom_spot_delete',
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
        if (null === $spot) {
            return $this->respond(['error' => 'unknown_spot'], JsonResponse::HTTP_NOT_FOUND);
        }

        if (!$spot->isCustom() || null === $spot->createdBy || !$spot->createdBy->equals(Uuid::fromString($visitor))) {
            return $this->respond(['error' => 'forbidden'], JsonResponse::HTTP_FORBIDDEN);
        }

        $this->em->remove($spot);
        $this->em->flush();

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
