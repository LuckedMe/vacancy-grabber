<?php

declare(strict_types=1);

namespace App\Presentation\GrabLog\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\Translation\TranslatorInterface;

class DefaultController extends AbstractController
{
    #[Route(
        path: '/grab-logs',
        name: 'web.grab-log',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        TranslatorInterface $translator,
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('grab-logs');

        return $this->render('@grab_log_templates/web/index.html.twig', [
            'site'         => $site,
            'page'         => $page,
            'header_title' => $translator->trans('GRAB_LOG.HEADER_TITLE'),
        ]);
    }
}
