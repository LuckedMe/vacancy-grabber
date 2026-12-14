<?php

declare(strict_types=1);

namespace App\Application\Vacancy\MessageHandler\Command;

use App\Application\Exception\Security\AccessDeniedException;
use App\Application\Security\Voter\CompanyNoteVoter;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Vacancy\DTO\VacancyNoteDTO;
use App\Application\Vacancy\DTOFactory\VacancyNoteDTOFactory;
use App\Application\Vacancy\Message\Command\CreateVacancyCompanyNoteCommand;
use App\Domain\Company\Repository\CompanyRepository;
use App\Domain\Note\Entity\Note;
use App\Domain\Note\Repository\NoteRepository;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class CreateVacancyCompanyNoteHandler implements CommandHandlerInterface
{
    public function __construct(
        private Security $security,
        private TranslatorInterface $translator,
        private NoteRepository $noteRepository,
        private UserRepository $userRepository,
        private CompanyRepository $companyRepository,
        private VacancyNoteDTOFactory $vacancyNoteDTOFactory,
    ) {
    }

    public function __invoke(CreateVacancyCompanyNoteCommand $command): VacancyNoteDTO
    {
        if (!$company = $this->companyRepository->findOneById($command->companyId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'COMPANY.NOT_FOUND', domain: 'validators'));
        }

        if (!$this->security->isGranted(CompanyNoteVoter::CREATE, [$command->userId, Note::class])) {
            throw new AccessDeniedException($this->translator->trans(id: 'SECURITY.ACCESS_DENIED', domain: 'security'));
        }

        $note = Note::forCompany(
            author: $command->userId ? $this->userRepository->findOneById($command->userId) : null,
            company: $company,
            description: $command->description,
            notedAt: $command->notedAt,
        );

        $this->noteRepository->save($note);

        return $this->vacancyNoteDTOFactory->fromEntity($note);
    }
}
