<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Infrastructure\SourceGrabber\DjinniSourceGrabber;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class DjinniSourceGrabberTest extends Unit
{
    #[DataProvider('sourceUrls')]
    public function testPageNumberIsAddedToTheQueryOfTheSourceUrl(string $sourceUrl, string $requestedUrl): void
    {
        $requested  = [];
        $httpClient = new MockHttpClient(static function (string $method, string $url) use (&$requested): MockResponse {
            $requested[] = $url;

            return new MockResponse('<html><body></body></html>');
        });

        (new DjinniSourceGrabber($httpClient))->grabPage($sourceUrl, 2);

        self::assertSame([$requestedUrl], $requested);
    }

    public static function sourceUrls(): array
    {
        return [
            'with filters'    => ['https://djinni.co/jobs/?primary_keyword=PHP', 'https://djinni.co/jobs/?primary_keyword=PHP&page=2'],
            'without a query' => ['https://djinni.co/jobs/keyword-php/', 'https://djinni.co/jobs/keyword-php/?page=2'],
            'with a fragment' => ['https://djinni.co/jobs/?primary_keyword=PHP#jobs', 'https://djinni.co/jobs/?primary_keyword=PHP&page=2'],
        ];
    }
}
