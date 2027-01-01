<?php

declare(strict_types=1);

namespace App\Infrastructure\SourceGrabber;

use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Grabber\GrabbedCompany;
use App\Domain\Source\Grabber\GrabbedVacancy;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function array_filter;
use function explode;
use function implode;
use function preg_match;
use function sleep;
use function str_starts_with;

/**
 * Reads the job lists of laravelukraine.com; the description of a vacancy is the short summary shown in the list.
 */
class LaravelUkraineSourceGrabber extends AbstractSourceGrabber
{
    public const int           GRAB_DELAY = 10;
    public const SourceGrabber GRABBER    = SourceGrabber::LaravelUkraine;

    private const string COMPANY_URL = 'https://laravelukraine.com/companies/';
    private const string CARD        = 'article[data-track-kind="vacancy"][data-track-section="listing"]';
    private const int    MAX_PAGES   = 20;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function grab(string $url): array
    {
        $result = [];
        $page   = 1;

        do {
            $crawler   = $this->fetch($url, $page);
            $vacancies = $this->parsePage($crawler);
            $result    = [...$result, ...$vacancies];
            $page++;
            sleep(self::GRAB_DELAY);
        } while ($vacancies && $page <= self::MAX_PAGES && $this->linksToPage($crawler, $page));

        return $result;
    }

    public function grabPage(string $url, int $page): array
    {
        return $this->parsePage($this->fetch($url, $page));
    }

    public function parseCompany(Crawler $node): ?GrabbedCompany
    {
        $chip = $node->filter('span[data-company-chip]');
        $name = $this->cleanText($chip->text(''));

        if ($name === null) {
            return null;
        }

        $link = (string) $chip->closest('a')?->attr('href');

        return new GrabbedCompany(
            url: preg_match('~/company-([^/?#]+)~', $link, $matches) ? self::COMPANY_URL . $matches[1] : null,
            name: $name,
        );
    }

    public function parseVacancy(Crawler $node): GrabbedVacancy
    {
        preg_match('/^vacancy-(\d+)$/', (string) $node->attr('wire:key'), $matches);
        $salaryIcon = $node->filter('i.fa-sack-dollar');

        return new GrabbedVacancy(
            externalId: $matches[1] ?? null,
            url: $node->attr('data-card-link'),
            title: $this->cleanText($node->filter('h2 a')->text('')),
            description: $this->cleanText($node->filter('h2 ~ p')->text('')),
            salary: $salaryIcon->count() > 0 ? $this->cleanText($salaryIcon->ancestors()->first()->text('')) : null,
            company: $this->parseCompany($node),
        );
    }

    private function fetch(string $url, int $page): Crawler
    {
        $response = $this->httpClient->request('GET', $this->pageUrl($url, $page));

        return new Crawler($response->getContent());
    }

    /**
     * The first page is the address without "page", and whatever follows "#" is never sent.
     */
    private function pageUrl(string $url, int $page): string
    {
        [$base, $query] = explode('?', explode('#', $url, 2)[0], 2) + [1 => ''];

        $params = array_filter(
            explode('&', $query),
            static fn (string $param) => $param !== '' && !str_starts_with($param, 'page=')
        );

        if ($page > 1) {
            $params[] = "page=$page";
        }

        return $params ? $base . '?' . implode('&', $params) : $base;
    }

    /**
     * @return list<GrabbedVacancy>
     */
    private function parsePage(Crawler $crawler): array
    {
        return $crawler->filter(self::CARD)->each(fn (Crawler $node) => $this->parseVacancy($node));
    }

    private function linksToPage(Crawler $crawler, int $page): bool
    {
        $links = $crawler->filter('a[href]')->each(static fn (Crawler $node) => (string) $node->attr('href'));

        foreach ($links as $link) {
            if (preg_match("/[?&]page=$page(?!\d)/", $link)) {
                return true;
            }
        }

        return false;
    }
}
