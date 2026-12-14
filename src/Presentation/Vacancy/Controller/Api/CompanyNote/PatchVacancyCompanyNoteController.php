<?php

declare(strict_types=1);

namespace App\Presentation\Vacancy\Controller\Api\CompanyNote;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Vacancy\DTO\VacancyNoteDTO;
use App\Application\Vacancy\Message\Command\PatchVacancyCompanyNoteCommand;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\ApiDocTag;
use App\Presentation\Shared\Util;
use App\Presentation\Vacancy\ControllerRequest\Api\PatchVacancyNoteRequest;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

final class PatchVacancyCompanyNoteController extends AbstractController
{
    #[Route(
        path: '/api/companies/{id}/notes/{noteId}',
        name: 'api.vacancy.company_note.patch',
        requirements: ['id' => Requirement::UUID, 'noteId' => Requirement::UUID],
        options: ['expose' => true],
        methods: ['PATCH']
    )]
    // general
    #[OA\Parameter(ref: '#/components/parameters/accept_language')]
    #[OA\Response(ref: '#/components/responses/error', response: Response::HTTP_UNPROCESSABLE_ENTITY)]
    #[OA\Response(ref: '#/components/responses/invalid_json', response: Response::HTTP_BAD_REQUEST)]
    #[OA\Response(ref: '#/components/responses/invalid_credentials', response: Response::HTTP_UNAUTHORIZED)]
    #[OA\Response(ref: '#/components/responses/forbidden', response: Response::HTTP_FORBIDDEN)]
    #[OA\Response(ref: '#/components/responses/not_found', response: Response::HTTP_NOT_FOUND)]
    // custom
    #[OA\Response(
        response: 200,
        description: 'Return details',
        content: new OA\JsonContent(ref: new Model(
            type: VacancyNoteDTO::class,
            groups: ['vacancy_note_details'],
        ))
    )]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: PatchVacancyNoteRequest::class)))]
    #[OA\Tag(name: ApiDocTag::VACANCY)]
    public function __invoke(
        #[CurrentUser] SecurityUser $user,
        Uuid $id,
        Uuid $noteId,
        PatchVacancyNoteRequest $request,
        MessageBus $messageBus,
    ): JsonResponse {
        $dto = $messageBus->handleCommand(new PatchVacancyCompanyNoteCommand(
            userId: $user->getId(),
            companyId: $id,
            noteId: $noteId,
            properties: $request->properties ?? [],
            notedAt: Util::normalizeDate($request->notedAt),
            description: $request->description,
        ));

        return $this->json(data: $dto, context: ['groups' => ['vacancy_note_details']]);
    }
}
