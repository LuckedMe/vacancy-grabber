<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\CmsService;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

class AuthController extends AbstractController
{
    #[Route(
        path: '/auth/login',
        name: 'web.auth.login',
        options: ['expose' => true],
        methods: ['POST', 'GET'],
    )]
    public function login(
        #[CurrentUser] ?SecurityUser $user,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        return $this->render('@user_templates/web/login.html.twig');
    }

    #[Route(
        path: '/auth/register',
        name: 'web.auth.register',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function register(
        #[CurrentUser] ?SecurityUser $user,
        CmsService $cmsService,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.auth.profile');
        }

        [$site, $page] = $cmsService->getPage('auth-register');

        return $this->render('@user_templates/web/register.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }

    #[Route(
        path: '/auth/logout',
        name: 'web.auth.logout',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function logout(): Response
    {
        throw new RuntimeException('Should be handled by security component');
    }

    #[Route(
        path: '/auth/forgot-password',
        name: 'web.auth.forgot_password',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function forgotPassword(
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

    /**
     * Opened from the Telegram message; the token is after "#", so it never reaches server logs.
     */
    #[Route(
        path: '/auth/reset-password',
        name: 'web.auth.reset_password',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function resetPassword(
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('auth-reset-password');

        return $this->render('@user_templates/web/reset-password.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
