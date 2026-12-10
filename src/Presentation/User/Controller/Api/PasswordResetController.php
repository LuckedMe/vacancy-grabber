<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\User\Message\Command\RequestPasswordResetCommand;
use App\Application\User\Message\Command\ResetPasswordCommand;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\User\ControllerRequest\Api\ForgotPasswordRequest;
use App\Presentation\User\ControllerRequest\Api\ResetPasswordRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    #[Route(
        path: '/api/auth/forgot-password',
        name: 'api.auth.forgot_password',
        options: ['expose' => true],
        methods: ['POST']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: ForgotPasswordRequest::class)))]
    #[OA\Response(response: Response::HTTP_OK, description: 'A link is sent if the account has Telegram connected')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function forgotPassword(
        ForgotPasswordRequest $request,
        Request $httpRequest,
        MessageBus $messageBus,
    ): JsonResponse {
        $messageBus->handleCommand(new RequestPasswordResetCommand(
            email: (string) $request->email,
            captchaToken: (string) $request->captchaToken,
            ip: $httpRequest->getClientIp(),
        ));

        return $this->json(data: []);
    }

    #[Route(
        path: '/api/auth/reset-password',
        name: 'api.auth.reset_password',
        options: ['expose' => true],
        methods: ['POST']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: ResetPasswordRequest::class)))]
    #[OA\Response(response: Response::HTTP_OK, description: 'The password is changed')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Tag(name: ApiDocTag::AUTH)]
    public function resetPassword(
        ResetPasswordRequest $request,
        MessageBus $messageBus,
    ): JsonResponse {
        $messageBus->handleCommand(new ResetPasswordCommand(
            token: (string) $request->token,
            password: (string) $request->password,
        ));

        return $this->json(data: []);
    }
}
