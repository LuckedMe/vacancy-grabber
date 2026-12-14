<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LogoutController extends AbstractController
{
    #[Route(
        path: '/auth/logout',
        name: 'web.auth.logout',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(): Response
    {
        throw new RuntimeException('Should be handled by security component');
    }
}
