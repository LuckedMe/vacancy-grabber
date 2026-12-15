<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\User\DTO\ProfileDTO;
use App\Application\User\DTOFactory\ProfileDTOFactory;
use App\Application\User\Message\Command\ChangeLocaleCommand;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Repository\UserRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

use function in_array;

final readonly class ChangeLocaleHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private SupportedLocales $supportedLocales,
        private ProfileDTOFactory $profileDTOFactory,
    ) {
    }

    public function __invoke(ChangeLocaleCommand $command): ProfileDTO
    {
        if (!$user = $this->userRepository->findOneById($command->userId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators'));
        }

        if (!in_array($command->locale, $this->supportedLocales->all(), true)) {
            throw ValidationFailedException::fromArray(
                [['path' => 'locale', 'message' => $this->translator->trans(id: 'PROFILE.LOCALE_UNSUPPORTED', domain: 'validators')]],
                $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
            );
        }

        $user->changeLocale($command->locale);
        $this->userRepository->save($user);

        return $this->profileDTOFactory->fromEntity($user);
    }
}
