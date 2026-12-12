<?php

declare(strict_types=1);

namespace App\Presentation\Vacancy\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    #[Route(
        path: '/vacancies',
        name: 'web.vacancy',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('vacancies');

        return $this->render('@vacancy_templates/web/index.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
