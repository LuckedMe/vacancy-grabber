<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Psr\Cache\InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Twig\Error\Error;

class CmsController extends AbstractController
{
    /**
     * @throws Error
     * @throws InvalidArgumentException
     */
    #[Route(
        path: '/{slug}',
        name: 'web.cms',
        requirements: ['slug' => Requirement::ASCII_SLUG],
        options: ['expose' => true],
        methods: ['GET', 'POST'],
    )]
    public function __invoke(
        ?string $slug,
        Request $request,
        CmsService $cmsService,
        #[Autowire('%env(string:TURNSTILE_SITE_KEY)%')] string $turnstileSiteKey,
    ): Response {
        return $cmsService->handleRequest($slug, $request, [
            'turnstile_site_key'                 => $turnstileSiteKey,
            CmsService::CONTEXT_TEMPLATE_DEFAULT => '@general_templates/web/cms/page/page.html.twig',
            CmsService::CONTEXT_TEMPLATE_PAGE    => '@general_templates/web/cms/page/page.html.twig',
            CmsService::CONTEXT_TEMPLATE_ARTICLE => '@general_templates/web/cms/page/article.html.twig',
        ]);
    }
}
