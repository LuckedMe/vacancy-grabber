<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Controller\Api;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\DTO\TranslationsDTO;
use App\Application\Shared\Message\Query\GetTranslationsQuery;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TranslationsController extends AbstractController
{
    /** how long a browser keeps the texts before it asks again, in seconds */
    private const int MAX_AGE = 300;

    #[Route(
        path: '/api/translations/{locale}',
        name: 'api.translations.get',
        requirements: ['locale' => '[A-Za-z_-]{2,10}'],
        options: ['expose' => true],
        methods: ['GET']
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The texts of the web app in the language, nested by the parts of their keys',
        content: new OA\JsonContent(ref: new Model(type: TranslationsDTO::class))
    )]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_NOT_FOUND)]
    #[OA\Tag(name: ApiDocTag::GENERAL)]
    public function __invoke(string $locale, MessageBus $messageBus): JsonResponse
    {
        $response = $this->json($messageBus->handleQuery(new GetTranslationsQuery($locale)));
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);

        return $response;
    }
}
