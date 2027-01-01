<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Exception\SourceRefusedException;
use App\Infrastructure\SourceGrabber\LaravelUkraineSourceGrabber;
use App\Infrastructure\SourceGrabber\TaggedGrabberProvider;
use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Symfony\Component\HttpClient\Exception\ClientException;
use Symfony\Component\HttpClient\Exception\ServerException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class TaggedGrabberProviderTest extends Unit
{
    #[DataProvider('statuses')]
    public function testOnlyARefusalOfTheSiteIsReportedAsOne(int $status, string $exception): void
    {
        $grabber  = new LaravelUkraineSourceGrabber(new MockHttpClient(new MockResponse('', ['http_code' => $status])));
        $provider = new TaggedGrabberProvider([$grabber]);
        $source   = Source::create(null, 'Laravel Ukraine', null, grabber: SourceGrabber::LaravelUkraine);

        $this->expectException($exception);

        $provider->forSource($source)->grab('https://laravelukraine.com/jobs');
    }

    public static function statuses(): array
    {
        return [
            'unauthorized'      => [401, SourceRefusedException::class],
            'forbidden'         => [403, SourceRefusedException::class],
            'not found'         => [404, SourceRefusedException::class],
            'gone'              => [410, SourceRefusedException::class],
            'too many requests' => [429, ClientException::class],
            'server error'      => [500, ServerException::class],
        ];
    }
}
