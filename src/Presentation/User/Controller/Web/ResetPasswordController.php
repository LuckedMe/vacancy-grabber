<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ResetPasswordController extends AbstractController
{
    /**
     * Opened from the Telegram message; the token is after "#", so it never reaches server logs.
     */
    #[Route(
        path: '/auth/reset-password',
        name: 'web.auth.reset_password',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('auth-reset-password');

        return $this->render('@user_templates/web/reset-password.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
