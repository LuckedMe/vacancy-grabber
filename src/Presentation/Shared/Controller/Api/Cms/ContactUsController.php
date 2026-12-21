<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Controller\Api\Cms;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\MessageBus;
use App\Application\User\Message\Command\SendContactMessageCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\Shared\ControllerRequest\ContactUsRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContactUsController extends AbstractController
{
    #[Route(
        path: '/api/cms/contact-us',
        name: 'api.cms.contact_us',
        options: ['expose' => true],
        methods: ['POST']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: ContactUsRequest::class)))]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'The message reached at least one administrator')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many requests from this IP, see the Retry-After header')]
    #[OA\Tag(name: ApiDocTag::CMS)]
    public function __invoke(
        ContactUsRequest $request,
        Request $httpRequest,
        MessageBus $messageBus,
        TranslatorInterface $translator,
        #[CurrentUser]
        ?SecurityUser $user = null,
    ): JsonResponse {
        $delivered = $messageBus->handleCommand(new SendContactMessageCommand(
            name: (string) $request->name,
            email: (string) $request->email,
            message: (string) $request->message,
            captchaToken: (string) $request->captchaToken,
            ip: $httpRequest->getClientIp(),
            telegramUsername: $request->telegramUsername,
            userId: $user?->getId(),
        ));

        // the message is stored by now: failing inside the handler would roll the storing back
        if ($delivered !== true) {
            throw ValidationFailedException::fromArray(
                [['path' => 'captcha_token', 'message' => $translator->trans(id: 'CONTACT.NOT_SENT', domain: 'validators')]],
                $translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
            );
        }

        return $this->json(data: [], status: Response::HTTP_CREATED);
    }
}
