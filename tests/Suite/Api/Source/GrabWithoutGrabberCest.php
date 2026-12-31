<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function array_map;
use function Zenstruck\Foundry\faker;

class GrabWithoutGrabberCest
{
    public function sourceWithoutGrabberIsNotGrabbed(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $owner      = $I->grabService(UserRepository::class)->findOneBy(['email' => $email]);
        $repository = $I->grabService(SourceRepository::class);
        $url        = Url::fromString('https://example.com/jobs');
        $without    = Source::create($owner, 'Without', $url, grabber: null);
        $with       = Source::create($owner, 'With', $url, grabber: SourceGrabber::Dou);
        $repository->save($without);
        $repository->save($with);
        $noUrl = Source::create($owner, 'No url', null, grabber: SourceGrabber::Dou);
        $repository->save($noUrl);

        $ready = array_map(static fn (Source $source): string => (string) $source->getId(), $repository->findAllReadyToGrab());
        $I->assertContains((string) $with->getId(), $ready);
        $I->assertNotContains((string) $without->getId(), $ready);

        $I->assertJsonRequest(url: '/api/sources/' . $without->getId() . '/grab', method: 'POST', expectedCode: HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains('The source has no grabber');

        $I->assertNotContains((string) $noUrl->getId(), $ready);
        $I->assertJsonRequest(url: '/api/sources/' . $noUrl->getId() . '/grab', method: 'POST', expectedCode: HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains('The source has no URL');
    }
}
