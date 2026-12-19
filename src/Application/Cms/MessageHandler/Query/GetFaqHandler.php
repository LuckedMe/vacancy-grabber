<?php

declare(strict_types=1);

namespace App\Application\Cms\MessageHandler\Query;

use App\Application\Cms\DTO\FaqDTO;
use App\Application\Cms\FaqProvider;
use App\Application\Cms\Message\Query\GetFaqQuery;
use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Domain\Shared\Exception\EntityNotFoundException;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class GetFaqHandler implements QueryHandlerInterface
{
    public function __construct(
        private FaqProvider $faqProvider,
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(GetFaqQuery $query): FaqDTO
    {
        return $this->faqProvider->find($query->faqSlug)
            ?? throw new EntityNotFoundException($this->translator->trans(id: 'GENERAL.NOT_FOUND', domain: 'validators'));
    }
}
