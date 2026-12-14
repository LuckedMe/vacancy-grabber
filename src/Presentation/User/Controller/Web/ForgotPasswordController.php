<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ForgotPasswordController extends AbstractController
{
    #[Route(
        path: '/auth/forgot-password',
        name: 'web.auth.forgot_password',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        #[CurrentUser] ?SecurityUser $user,
        CmsService $cmsService,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        [$site, $page] = $cmsService->getPage('auth-forgot-password');

        return $this->render('@user_templates/web/forgot-password.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
