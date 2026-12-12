<?php

declare(strict_types=1);

namespace App\Presentation\GrabLog\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    #[Route(
        path: '/grab-logs',
        name: 'web.grab-log',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('grab-logs');

        return $this->render('@grab_log_templates/web/index.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
