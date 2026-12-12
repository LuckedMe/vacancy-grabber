<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use LuckedMe\CmsClientBundle\Service\CmsService;
use Psr\Cache\InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Error\Error;

final class ProfileController extends AbstractController
{
    /**
     * @throws Error
     * @throws InvalidArgumentException
     */
    #[Route(
        path: '/auth/profile',
        name: 'web.auth.profile',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        Request $request,
        CmsService $cmsService,
    ): Response {
        [$site, $page] = $cmsService->getPage('auth-profile');

        return $this->render('@user_templates/web/profile.html.twig', [
            'site' => $site,
            'page' => $page,
        ]);
    }
}
