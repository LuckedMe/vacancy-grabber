<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use App\Domain\Vacancy\Entity\Vacancy;
use App\Domain\Vacancy\Repository\VacancyRepository;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function Zenstruck\Foundry\faker;

class VacancyOfSourceWithoutUrlCest
{
    public function vacancyListShowsTheSourceWithoutLink(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $owner  = $I->grabService(UserRepository::class)->findOneBy(['email' => $email]);
        $source = Source::create($owner, 'Manual', null);
        $I->grabService(SourceRepository::class)->save($source);
        $I->grabService(VacancyRepository::class)->save(Vacancy::create($owner, 'By hand', source: $source));
        $I->loginAsUser($email);

        $I->sendGet('/api/vacancies');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['title' => 'By hand', 'source_name' => 'Manual', 'source_url' => null]);
    }
}
