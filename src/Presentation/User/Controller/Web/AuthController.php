<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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
        #[Autowire('%env(string:TURNSTILE_SITE_KEY)%')] string $turnstileSiteKey,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        return $this->render('@user_templates/web/register.html.twig', [
            'turnstile_site_key' => $turnstileSiteKey,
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
        #[Autowire('%env(string:TURNSTILE_SITE_KEY)%')] string $turnstileSiteKey,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        return $this->render('@user_templates/web/forgot-password.html.twig', [
            'turnstile_site_key' => $turnstileSiteKey,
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
    public function resetPassword(): Response
    {
        return $this->render('@user_templates/web/reset-password.html.twig');
    }
}
