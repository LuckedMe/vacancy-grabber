<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Domain\Source\Entity\SourceGrabber;
use App\Infrastructure\SourceGrabber\LaravelUkraineSourceGrabber;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LaravelUkraineSourceGrabberTest extends Unit
{
    private const string URL = 'https://laravelukraine.com/jobs/tech-symfony';

    /** @var list<string> */
    private array $requested = [];

    public function testCardIsParsed(): void
    {
        $grabber = $this->grabber($this->listing());
        $vacancy = $grabber->grabPage(self::URL, 1)[0];

        self::assertSame(SourceGrabber::LaravelUkraine, $grabber->getGrabber());
        self::assertSame('1112', $vacancy->externalId);
        self::assertSame('https://laravelukraine.com/jobs/truelabel-senior-php-software-engineer', $vacancy->url);
        self::assertSame('Senior PHP Software Engineer', $vacancy->title);
        self::assertStringStartsWith('Шукаємо Senior PHP-розробника', $vacancy->description);
        self::assertSame('TrueLabel', $vacancy->company?->name);
        self::assertSame('https://laravelukraine.com/companies/truelabel', $vacancy->company?->url);
    }

    public function testSalaryAndCompanyAreOptional(): void
    {
        [$noSalary, $withSalary, $noCompany] = $this->grabber($this->listing())->grabPage(self::URL, 1);

        self::assertNull($noSalary->salary);
        self::assertSame('₴25 000-127 000', $withSalary->salary);
        self::assertNull($noCompany->company);
        self::assertSame('1034', $noCompany->externalId);
    }

    public function testCardWithoutExpectedMarkupHasNoValues(): void
    {
        $html    = '<article data-track-kind="vacancy" data-track-section="listing"></article>';
        $vacancy = $this->grabber($html)->grabPage(self::URL, 1)[0];

        self::assertNull($vacancy->externalId);
        self::assertNull($vacancy->url);
        self::assertNull($vacancy->title);
        self::assertNull($vacancy->description);
        self::assertNull($vacancy->salary);
        self::assertNull($vacancy->company);
    }

    #[DataProvider('sourceUrls')]
    public function testPageNumberIsAddedToTheSourceUrl(string $sourceUrl, string $requestedUrl): void
    {
        $this->grabber('')->grabPage($sourceUrl, 2);

        self::assertSame([$requestedUrl], $this->requested);
    }

    public static function sourceUrls(): array
    {
        return [
            'plain'             => [self::URL, self::URL . '?page=2'],
            'with a query'      => [self::URL . '?x=1', self::URL . '?x=1&page=2'],
            'with a fragment'   => [self::URL . '#jobs', self::URL . '?page=2'],
            'with its own page' => [self::URL . '?page=5', self::URL . '?page=2'],
            'page among others' => [self::URL . '?page=5&x=1', self::URL . '?x=1&page=2'],
        ];
    }

    public function testAllPagesAreRead(): void
    {
        $first  = $this->listing() . '<a href="' . self::URL . '?page=2">2</a>';
        $result = $this->grabber($first, $this->listing())->grab(self::URL);

        self::assertSame([self::URL, self::URL . '?page=2'], $this->requested);
        self::assertCount(6, $result);
    }

    public function testEmptyListIsOneRequest(): void
    {
        $result = $this->grabber('<a href="?page=2">2</a>')->grab(self::URL);

        self::assertSame([], $result);
        self::assertSame([self::URL], $this->requested);
    }

    private function listing(): string
    {
        return file_get_contents(codecept_data_dir('laravel-ukraine/listing.html'));
    }

    private function grabber(string ...$pages): LaravelUkraineSourceGrabber
    {
        return new LaravelUkraineSourceGrabber(new MockHttpClient(
            function (string $method, string $url) use (&$pages): MockResponse {
                $this->requested[] = $url;

                return new MockResponse('<html><head><meta charset="utf-8"></head><body>' . array_shift($pages) . '</body></html>');
            }
        ));
    }
}
