<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Query;

use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Application\User\DTO\MeDTO;
use App\Application\User\DTOFactory\MeDTOFactory;
use App\Application\User\Message\Query\GetMeQuery;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Repository\UserRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class GetMeHandler implements QueryHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private MeDTOFactory $meDTOFactory,
    ) {
    }

    public function __invoke(GetMeQuery $query): MeDTO
    {
        if (!$user = $this->userRepository->findOneById($query->userId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators'));
        }

        return $this->meDTOFactory->fromEntity($user);
    }
}
