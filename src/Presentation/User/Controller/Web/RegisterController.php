<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\CmsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class RegisterController extends AbstractController
{
    #[Route(
        path: '/auth/register',
        name: 'web.auth.register',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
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
}
