<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Controller\Api\Cms;

use App\Application\Cms\DTO\FaqDTO;
use App\Application\Cms\Message\Query\GetFaqQuery;
use App\Application\Shared\Bus\MessageBus;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FaqController extends AbstractController
{
    #[Route(
        path: '/api/cms/faqs/{faqSlug}',
        name: 'api.cms.faq',
        // the slug becomes part of the address asked of the CMS: nothing that could point elsewhere
        requirements: ['faqSlug' => '[A-Za-z0-9_-]{1,255}'],
        options: ['expose' => true],
        methods: ['GET']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(response: Response::HTTP_OK, description: 'The questions and answers of the FAQ', content: new OA\JsonContent(ref: new Model(type: FaqDTO::class)))]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_NOT_FOUND)]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many requests from this IP, see the Retry-After header')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_BAD_GATEWAY)]
    #[OA\Tag(name: ApiDocTag::CMS)]
    public function __invoke(string $faqSlug, MessageBus $messageBus): JsonResponse
    {
        return $this->json($messageBus->handleQuery(new GetFaqQuery($faqSlug)));
    }
}
