<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\Message\Command\RegisterUserCommand;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\User\ControllerRequest\Api\RegisterRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterController extends AbstractController
{
    #[Route(
        path: '/api/auth/register',
        name: 'api.auth.register',
        options: ['expose' => true],
        methods: ['POST']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: RegisterRequest::class)))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The account is created and waits for approval')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function __invoke(
        RegisterRequest $request,
        Request $httpRequest,
        MessageBus $messageBus,
    ): JsonResponse {
        $messageBus->handleCommand(new RegisterUserCommand(
            email: (string) $request->email,
            password: (string) $request->password,
            firstName: $request->firstName,
            lastName: $request->lastName,
            captchaToken: (string) $request->captchaToken,
            ip: $httpRequest->getClientIp(),
            locale: $httpRequest->getLocale(),
        ));

        return $this->json(data: [], status: Response::HTTP_CREATED);
    }
}
