<?php

declare(strict_types=1);

namespace App\Presentation\User\Controller\Web;

use App\Infrastructure\Security\SecurityUser;
use LuckedMe\CmsClientBundle\Service\PageService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ContactUsController extends AbstractController
{
    #[Route(
        path: '/contact-us',
        name: 'web.contact_us',
        options: ['expose' => true],
        methods: ['GET'],
    )]
    public function __invoke(
        PageService $pageService,
        #[CurrentUser] ?SecurityUser $user,
        #[Autowire('%env(string:TURNSTILE_SITE_KEY)%')] string $turnstileSiteKey,
    ): Response {
        $page = $pageService->getPage('contact-us');

        return $this->render('@user_templates/web/contact-us.html.twig', [
            'page'               => $page,
            'header_title'       => $page?->title,
            'turnstile_site_key' => $turnstileSiteKey,
            'contact_name'       => (string) $user?->getUser()->getFullName(),
            'contact_email'      => (string) $user?->getUser()->getEmail(),
            'contact_telegram'   => (string) $user?->getUser()->getTelegramUsername(),
        ]);
    }
}
