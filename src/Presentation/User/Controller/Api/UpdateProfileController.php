<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\DTO\ProfileDTO;
use App\Application\User\Message\Command\UpdateProfileCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\User\ControllerRequest\Api\UpdateProfileRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class UpdateProfileController extends AbstractController
{
    #[Route(
        path: '/api/profile',
        name: 'api.profile.update',
        options: ['expose' => true],
        methods: ['PUT']
    )]
    // general
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    // custom
    #[OA\Response(
        response: 200,
        description: 'Return the updated profile of the current user',
        content: new OA\JsonContent(ref: new Model(
            type: ProfileDTO::class,
            groups: ['profile'],
        ))
    )]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: UpdateProfileRequest::class)))]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        UpdateProfileRequest $request,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleCommand(new UpdateProfileCommand(
            userId: $user->getId(),
            firstName: $request->firstName,
            lastName: $request->lastName,
            email: (string) $request->email,
            telegramUsername: $request->telegramUsername,
            telegramNotificationsEnabled: (bool) $request->telegramNotificationsEnabled,
            currentPassword: $request->currentPassword,
            locale: $request->locale,
        ));

        return $this->json(data: $dto, context: ['groups' => ['profile']]);
    }
}
