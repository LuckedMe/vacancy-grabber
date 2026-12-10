<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ProfileController extends AbstractController
{
    #[Route(
        path: '/auth/profile',
        name: 'web.auth.profile',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        TranslatorInterface $translator,
    ): Response {
        return $this->render('@user_templates/web/profile.html.twig', [
            'header_title' => $translator->trans('PROFILE.HEADER_TITLE'),
        ]);
    }
}
