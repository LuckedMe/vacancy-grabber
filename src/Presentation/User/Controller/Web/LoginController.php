<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class LoginController extends AbstractController
{
    #[Route(
        path: '/auth/login',
        name: 'web.auth.login',
        options: ['expose' => true],
        methods: ['POST', 'GET'],
    )]
    public function __invoke(
        #[CurrentUser] ?SecurityUser $user,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        return $this->render('@user_templates/web/login.html.twig');
    }
}
