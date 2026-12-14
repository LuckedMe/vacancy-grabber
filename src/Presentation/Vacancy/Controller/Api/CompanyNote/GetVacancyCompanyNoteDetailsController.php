<?php

declare(strict_types=1);

namespace App\Presentation\Vacancy\Controller\Api\CompanyNote;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Vacancy\DTO\VacancyNoteDTO;
use App\Application\Vacancy\Message\Query\GetVacancyCompanyNoteDetailsQuery;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final class GetVacancyCompanyNoteDetailsController extends AbstractController
{
    #[Route(
        path: '/api/companies/{id}/notes/{noteId}',
        name: 'api.vacancy.company_note.details',
        requirements: ['id' => Requirement::UUID, 'noteId' => Requirement::UUID],
        options: ['expose' => true],
        methods: ['GET']
    )]
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    #[OA\Response(ref: '#/components/responses/forbidden', response: Response::HTTP_FORBIDDEN)]
    #[OA\Response(ref: '#/components/responses/not_found', response: Response::HTTP_NOT_FOUND)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'Returns details',
        content: new OA\JsonContent(
            ref: new Model(
                type: VacancyNoteDTO::class,
                groups: ['vacancy_note_details']
            )
        ),
    )]
    #[OA\Tag(name: ApiDocTag::VACANCY)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        Uuid $id,
        Uuid $noteId,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleQuery(new GetVacancyCompanyNoteDetailsQuery(
            userId: $user->getId(),
            companyId: $id,
            noteId: $noteId,
        ));

        return $this->json(data: $dto, context: ['groups' => ['vacancy_note_details']]);
    }
}
