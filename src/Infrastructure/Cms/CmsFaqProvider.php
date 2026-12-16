<?php

declare(strict_types=1);

namespace App\Infrastructure\Cms;

use App\Application\Cms\DTO\FaqDTO;
use App\Application\Cms\DTO\FaqItemDTO;
use App\Application\Cms\FaqProvider;
use App\Application\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\DTO\Data\FaqItemDTO as CmsFaqItemDTO;
use LuckedMe\CmsClientBundle\Exception\CommunicationException as CmsCommunicationException;
use LuckedMe\CmsClientBundle\Service\FaqService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_map;
use function array_values;

final readonly class CmsFaqProvider implements FaqProvider
{
    public function __construct(
        private FaqService $faqService,
        private TranslatorInterface $translator,
    ) {
    }

    public function find(string $faqId): ?FaqDTO
    {
        try {
            // without the exception the client caches the null of a failure as if it were the FAQ
            $faq = $this->faqService->getFaq($faqId, throwException: true);
        } catch (CmsCommunicationException $e) {
            if ($e->getCode() === Response::HTTP_NOT_FOUND) {
                return null;
            }

            throw new CommunicationException($this->translator->trans(id: 'GENERAL.CMS_UNAVAILABLE', domain: 'validators'), previous: $e);
        }

        if ($faq === null) {
            return null;
        }

        return new FaqDTO(
            title: $faq->title,
            items: array_values(array_map(
                static fn (CmsFaqItemDTO $item): FaqItemDTO => new FaqItemDTO($item->title, $item->content),
                $faq->items ?? [],
            )),
        );
    }
}
