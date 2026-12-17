<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Controller\Api\Cms;

use App\Application\Cms\DTO\SitemapDTO;
use App\Application\Cms\Message\Query\GetSitemapQuery;
use App\Application\Shared\Bus\MessageBus;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SitemapController extends AbstractController
{
    #[Route(
        path: '/api/cms/sitemap',
        name: 'api.cms.sitemap',
        options: ['expose' => true],
        methods: ['GET']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(response: Response::HTTP_OK, description: 'The tree of the pages of the site', content: new OA\JsonContent(ref: new Model(type: SitemapDTO::class)))]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many requests from this IP, see the Retry-After header')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_BAD_GATEWAY)]
    #[OA\Tag(name: ApiDocTag::CMS)]
    public function __invoke(Request $request, MessageBus $messageBus): JsonResponse
    {
        return $this->json($messageBus->handleQuery(new GetSitemapQuery($request->getLocale())));
    }
}
