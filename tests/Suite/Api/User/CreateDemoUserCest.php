<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class CreateDemoUserCest
{
    public function demoUserCanLogIn(ApiTester $I): void
    {
        $this->runCommand($I);

        $user = UserFactory::repository()->findOneBy(['email' => 'demo@example.com']);
        $I->assertSame('John Doe', $user->getFullName());
        $I->assertTrue($user->isActive());
        $I->assertSame(['ROLE_USER'], $user->getRoles());
        $this->logIn($I);

        /** @var SourceRepository $sourceRepository */
        $sourceRepository = $I->grabService(SourceRepository::class);
        $urls             = array_map(static fn (Source $source) => (string) $source->getUrl(), $sourceRepository->findAllByUserId($user->getId()));
        $I->assertCount(2, $urls);
        $I->assertContains('https://jobs.dou.ua/vacancies/?remote&category=Unity', $urls);
        $I->assertContains('https://djinni.co/jobs/?search_type=basic-search&primary_keyword=Unity%20Developer&format=remote', $urls);
    }

    public function runningItAgainRestoresTheDemoUser(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'demo@example.com', 'firstName' => 'Changed', 'active' => false]);

        $this->runCommand($I);

        $I->assertCount(1, UserFactory::repository()->findBy(['email' => 'demo@example.com']));
        $this->logIn($I);
    }

    private function runCommand(ApiTester $I): void
    {
        $application = new Application($I->grabService('kernel'));

        new CommandTester($application->find('app-dev:create-demo-user'))->execute([]);
    }

    private function logIn(ApiTester $I): void
    {
        $I->assertJsonRequest(url: '/api/auth/login', method: 'POST', expectedCode: HttpCode::OK, data: ['username' => 'demo@example.com', 'password' => 'demo']);
    }
}
