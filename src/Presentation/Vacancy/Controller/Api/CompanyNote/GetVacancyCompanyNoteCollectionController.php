<?php

declare(strict_types=1);

namespace App\Presentation\Vacancy\Controller\Api\CompanyNote;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Vacancy\DTO\VacancyNoteCollectionDTO;
use App\Application\Vacancy\Message\Query\GetVacancyCompanyNoteCollectionQuery;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\Vacancy\ControllerRequest\Api\GetNoteCollectionRequest;
use App\Presentation\Vacancy\Factory\VacancyCompanyNoteCriteriaFactory;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

class GetVacancyCompanyNoteCollectionController extends AbstractController
{
    #[Route(
        path: '/api/companies/{id}/notes',
        name: 'api.vacancy.company_note.collection',
        requirements: ['id' => Requirement::UUID],
        options: ['expose' => true],
        methods: ['GET']
    )]
    // general
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    #[OA\Response(ref: '#/components/responses/forbidden', response: Response::HTTP_FORBIDDEN)]
    #[OA\Response(ref: '#/components/responses/not_found', response: Response::HTTP_NOT_FOUND)]
    // custom
    #[OA\Parameter(ref: '#/components/parameters/page')]
    #[OA\Parameter(ref: '#/components/parameters/per_page')]
    #[OA\Parameter(ref: '#/components/parameters/query')]
    // #[OA\Parameter(ref: '#/components/parameters/sort')]
    #[OA\Parameter(
        name: 'sort',
        in: 'query',
        required: false,
        schema: new OA\Schema(
            type: 'string',
            default: 'created_at asc'
        ),
        examples: [
            new OA\Examples(example: 'created_at asc', summary: 'Sort by created_at asc', value: 'created_at asc'),
            new OA\Examples(example: 'created_at desc', summary: 'Sort by created_at desc', value: 'created_at desc'),
        ]
    )]
    #[OA\Parameter(ref: '#/components/parameters/start_day')]
    #[OA\Parameter(ref: '#/components/parameters/end_day')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Returns collection',
        content: new OA\JsonContent(
            ref: new Model(
                type: VacancyNoteCollectionDTO::class,
                groups: ['collection_meta', 'vacancy_note_collection', 'vacancy_note_info']
            )
        ),
    )]
    #[OA\Tag(name: ApiDocTag::VACANCY)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        Uuid $id,
        GetNoteCollectionRequest $request,
        VacancyCompanyNoteCriteriaFactory $factory,
        MessageBus $messageBus,
    ): JsonResponse {
        return $this->json(
            $messageBus->handleQuery(
                new GetVacancyCompanyNoteCollectionQuery(
                    $factory->fromCollectionRequest($user, $id, $request)
                )
            ),
            context: ['groups' => ['collection_meta', 'vacancy_note_collection', 'vacancy_note_info']]
        );
    }
}
