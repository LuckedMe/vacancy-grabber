<?php

declare(strict_types=1);

namespace App\Presentation\Source\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Source\DTO\GrabSourceResultDTO;
use App\Application\Source\Message\Command\GrabSourceCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\Shared\TooManyRequestsMessage;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

use function max;
use function time;

final class GrabController extends AbstractController
{
    #[Route(
        path: '/api/sources/{id}/grab',
        name: 'api.source.grab',
        requirements: ['id' => Requirement::UUID],
        options: ['expose' => true],
        methods: ['POST']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    #[OA\Response(ref: '#/components/responses/forbidden', response: Response::HTTP_FORBIDDEN)]
    #[OA\Response(ref: '#/components/responses/not_found', response: Response::HTTP_NOT_FOUND)]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many grabs, see the Retry-After header')]
    // custom
    #[OA\Response(
        response: 200,
        description: 'Returns stat details',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'counter_vacancy_created', type: 'number', default: 0),
                new OA\Property(property: 'counter_vacancy_updated', type: 'number', default: 0),
            ],
        )
    )]
    #[OA\Tag(name: ApiDocTag::SOURCE)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        Uuid $id,
        MessageBus $messageBus,
        #[Autowire(service: 'limiter.grab')]
        RateLimiterFactoryInterface $grabLimiter,
        TranslatorInterface $translator,
    ): JsonResponse {
        $limit = $grabLimiter->create((string) $user->getId())->consume();

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(max(1, $limit->getRetryAfter()->getTimestamp() - time()), TooManyRequestsMessage::for($translator, 'GRABS', $limit));
        }

        /** @var GrabSourceResultDTO $result */
        $result = $messageBus->handleCommand(new GrabSourceCommand(userId: $user->getId(), sourceId: $id));

        return $this->json([
            'counter_vacancy_created' => $result->vacanciesCreated,
            'counter_vacancy_updated' => $result->vacanciesUpdated,
        ]);
    }
}
