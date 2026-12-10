<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Query;

use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Application\User\DTO\ProfileDTO;
use App\Application\User\DTOFactory\ProfileDTOFactory;
use App\Application\User\Message\Query\GetProfileQuery;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Repository\UserRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class GetProfileHandler implements QueryHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private ProfileDTOFactory $profileDTOFactory,
    ) {
    }

    public function __invoke(GetProfileQuery $query): ProfileDTO
    {
        if (!$user = $this->userRepository->findOneById($query->userId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators'));
        }

        return $this->profileDTOFactory->fromEntity($user);
    }
}
