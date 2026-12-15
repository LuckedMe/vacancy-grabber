<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\DTO\ProfileDTO;
use App\Application\User\Message\Command\ChangeLocaleCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\User\ControllerRequest\Api\ChangeLocaleRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ChangeLocaleController extends AbstractController
{
    #[Route(
        path: '/api/profile/locale',
        name: 'api.profile.locale',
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
        description: 'Change the language of the current user',
        content: new OA\JsonContent(ref: new Model(
            type: ProfileDTO::class,
            groups: ['profile'],
        ))
    )]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: ChangeLocaleRequest::class)))]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        ChangeLocaleRequest $request,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleCommand(new ChangeLocaleCommand(
            userId: $user->getId(),
            locale: (string) $request->locale,
        ));

        return $this->json(data: $dto, context: ['groups' => ['profile']]);
    }
}
