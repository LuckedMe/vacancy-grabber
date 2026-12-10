<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\DTO\TelegramLinkDTO;
use App\Application\User\Message\Command\CreateTelegramLinkCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class CreateTelegramLinkController extends AbstractController
{
    #[Route(
        path: '/api/profile/telegram-link',
        name: 'api.profile.telegram_link',
        options: ['expose' => true],
        methods: ['POST']
    )]
    // general
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    // custom
    #[OA\Response(
        response: 200,
        description: 'Return a one-time link that connects a Telegram chat to the current user',
        content: new OA\JsonContent(ref: new Model(
            type: TelegramLinkDTO::class,
            groups: ['telegram_link'],
        ))
    )]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleCommand(new CreateTelegramLinkCommand(userId: $user->getId()));

        return $this->json(data: $dto, context: ['groups' => ['telegram_link']]);
    }
}
