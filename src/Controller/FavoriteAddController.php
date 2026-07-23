<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Favorite;
use App\Repository\FavoriteRepository;
use App\Repository\SpotRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * Stars a spot for an anonymous visitor.
 *
 * No CSRF (no ambient credential — see FavoriteListController); the JSON content-type
 * requirement blocks HTML-form-based cross-site posts (forms cannot send
 * application/json, and a cross-origin JSON fetch fails its CORS preflight since we
 * send no CORS headers).
 */
final readonly class FavoriteAddController
{
    public function __construct(
        private SpotRepository $spots,
        private FavoriteRepository $favorites,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/favorites', name: 'favorite_add', methods: [Request::METHOD_POST])]
    public function __invoke(Request $request): JsonResponse
    {
        if ('json' !== $request->getContentTypeFormat()) {
            return $this->respond(['error' => 'json_required'], JsonResponse::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        try {
            $payload = json_decode($request->getContent(), true, 8, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->respond(['error' => 'invalid_json'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $visitor = \is_array($payload) && \is_string($payload['visitor'] ?? null) ? $payload['visitor'] : '';
        $slug = \is_array($payload) && \is_string($payload['slug'] ?? null) ? $payload['slug'] : '';

        if (!Uuid::isValid($visitor)) {
            return $this->respond(['error' => 'invalid_visitor'], JsonResponse::HTTP_BAD_REQUEST);
        }
        $visitorId = Uuid::fromString($visitor);

        $spot = $this->spots->findOneBySlug($slug);
        // A foreign custom spot is not favoritable — and its existence is not confirmed.
        if (null === $spot || ($spot->isCustom() && (null === $spot->createdBy || !$spot->createdBy->equals($visitorId)))) {
            return $this->respond(['error' => 'unknown_spot'], JsonResponse::HTTP_NOT_FOUND);
        }

        if (null !== $this->favorites->findOneByVisitorAndSpot($visitorId, $spot)) {
            return $this->respond([], JsonResponse::HTTP_NO_CONTENT);
        }

        try {
            $this->favorites->save(Favorite::create($visitorId, $spot, $this->clock->now()));
        } catch (UniqueConstraintViolationException) {
            // Concurrent duplicate — same outcome as "already starred".
            return $this->respond([], JsonResponse::HTTP_NO_CONTENT);
        }

        return $this->respond([], JsonResponse::HTTP_CREATED);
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
