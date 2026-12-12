<?php

declare(strict_types=1);

namespace App\Presentation\Source\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    #[Route(
        path: '/sources',
        name: 'web.source',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        Request $request,
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('sources');

        return $this->render('@source_templates/web/index.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
