<?php

declare(strict_types=1);

namespace App\Application\Source\Validation;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Domain\Source\Repository\SourceRepository;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A user cannot have two sources with the same name.
 */
final readonly class UniqueSourceName
{
    public function __construct(
        private SourceRepository $sourceRepository,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param Uuid|null $sourceId the source being changed, null for a new one
     *
     * @throws ValidationFailedException
     */
    public function assert(?Uuid $userId, ?string $name, ?Uuid $sourceId = null): void
    {
        // neither a source without an owner nor one without a name is restricted
        if ($userId === null || $name === null) {
            return;
        }

        $source = $this->sourceRepository->findOneByUserIdAndName($userId, $name);

        if ($source === null || ($sourceId !== null && $source->getId()->equals($sourceId))) {
            return;
        }

        $message = $this->translator->trans(id: 'SOURCE.NAME_TAKEN', domain: 'validators');

        throw ValidationFailedException::fromArray([['message' => $message, 'path' => 'name']], $message);
    }
}
