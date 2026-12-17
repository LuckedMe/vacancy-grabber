<?php

declare(strict_types=1);

namespace App\Infrastructure\Cms;

use App\Application\Cms\DTO\SitemapEntryDTO;
use App\Application\Cms\SitemapProvider;
use App\Application\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\DTO\Data\SitemapItemDTO;
use LuckedMe\CmsClientBundle\Exception\CommunicationException as CmsCommunicationException;
use LuckedMe\CmsClientBundle\Service\PageService;
use LuckedMe\CmsClientBundle\Service\SiteService;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_map;
use function array_values;
use function count;

final readonly class CmsSitemapProvider implements SitemapProvider
{
    private const int PAGES_PER_REQUEST = 100;

    public function __construct(
        private SiteService $siteService,
        private PageService $pageService,
        private TranslatorInterface $translator,
    ) {
    }

    public function entries(): array
    {
        try {
            $sitemap = $this->siteService->getSitemap(isTree: true, throwException: true);
        } catch (CmsCommunicationException $e) {
            throw $this->unavailable($e);
        }

        return $this->toEntries($sitemap->items);
    }

    public function titles(): array
    {
        $titles = [];
        $page   = 1;

        do {
            try {
                $list = $this->pageService->getPages(['page' => $page++, 'per_page' => self::PAGES_PER_REQUEST], throwException: true);
            } catch (CmsCommunicationException $e) {
                throw $this->unavailable($e);
            }

            $known = count($titles);

            foreach ($list->items as $item) {
                $titles[$item->slug] = $item->title ?? '';
            }
            // a page of the list with nothing new ends it: the CMS may answer the same one whatever is asked
        } while (count($titles) > $known && count($titles) < ($list->meta?->paginator->total ?? 0));

        return $titles;
    }

    /**
     * @param array<int, SitemapItemDTO> $items
     *
     * @return list<SitemapEntryDTO>
     */
    private function toEntries(array $items): array
    {
        return array_values(array_map(
            fn (SitemapItemDTO $item): SitemapEntryDTO => new SitemapEntryDTO(
                slug: $item->slug,
                isHomepage: $item->isHomepage,
                indexed: $item->indexed,
                children: $this->toEntries($item->children),
            ),
            $items,
        ));
    }

    private function unavailable(CmsCommunicationException $e): CommunicationException
    {
        return new CommunicationException($this->translator->trans(id: 'GENERAL.CMS_UNAVAILABLE', domain: 'validators'), previous: $e);
    }
}
