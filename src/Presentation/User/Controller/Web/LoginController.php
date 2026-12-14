<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\CmsService;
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
        CmsService $cmsService,
    ): Response {
        if ($user !== null) {
            return $this->redirectToRoute('web.homepage');
        }

        [$site, $page] = $cmsService->getPage('auth-login');

        return $this->render('@user_templates/web/login.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
