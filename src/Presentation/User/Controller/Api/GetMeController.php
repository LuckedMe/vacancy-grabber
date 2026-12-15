<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\DTO\MeDTO;
use App\Application\User\Message\Query\GetMeQuery;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class GetMeController extends AbstractController
{
    #[Route(
        path: '/api/auth/me',
        name: 'api.auth.me',
        options: ['expose' => true],
        methods: ['GET']
    )]
    // general
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    // custom
    #[OA\Response(
        response: 200,
        description: 'Return my details',
        content: new OA\JsonContent(ref: new Model(
            type: MeDTO::class,
            groups: ['me_details'],
        ))
    )]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleQuery(new GetMeQuery(userId: $user->getId()));

        return $this->json(data: $dto, context: ['groups' => ['me_details']]);
    }
}
