<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Company;

use App\Domain\Company\Entity\Company;
use App\Domain\Note\Entity\Note;
use App\Domain\User\Entity\User;
use App\Domain\Vacancy\Entity\Vacancy;
use App\Tests\Factory\CompanyFactory;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use App\Tests\Support\Traits\Auth\LoginSuccessDataProviderTrait;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;
use DateTimeImmutable;

use function array_values;
use function codecept_data_dir;
use function Zenstruck\Foundry\faker;

class CollectionCest
{
    use LoginSuccessDataProviderTrait;

    public function collectionUnauthorizedFailed(ApiTester $I/* , Example $example */): void
    {
        $I->assertJsonRequest(
            url: '/api/companies',
            method: 'GET',
            expectedCode: HttpCode::UNAUTHORIZED,
            jsonSchema: codecept_data_dir('schemas/error.json'),
        );
    }

    #[DataProvider('frontLoginSuccessDataProvider')]
    public function collectionSuccess(ApiTester $I, Example $example): void
    {
        [$roles, $expected] = array_values((array) $example->getIterator());

        $email = faker()->email();
        UserFactory::createUser(['roles' => $roles, 'email' => $email]);

        $I->loginAsUser($email);
        $I->assertJsonCollection(
            url: '/api/companies',
            method: 'GET',
            expectedCode: HttpCode::OK,
            jsonSchema: [
                codecept_data_dir('schemas/success.collection.json'),
                codecept_data_dir('schemas/company/company.collection.json'),
            ],
        );
    }

    public function collectionCountsOwnCompanyNotes(ApiTester $I): void
    {
        $email   = faker()->email();
        $userId  = UserFactory::createUser(['email' => $email])->getId();
        $otherId = UserFactory::createUser()->getId();
        $noted   = CompanyFactory::createOne()->getId();
        $silent  = CompanyFactory::createOne()->getId();

        $entityManager = $I->grabService('doctrine.orm.entity_manager');
        $author        = $entityManager->find(User::class, $userId);
        $company       = $entityManager->find(Company::class, $noted);
        $notedAt       = new DateTimeImmutable('2026-12-01');

        // the list only has companies with a vacancy of the user
        $vacancy = new Vacancy();
        $vacancy->assignTo($author);
        $vacancy->assignCompany($company);
        $entityManager->persist($vacancy);

        $other = new Vacancy();
        $other->assignTo($author);
        $other->assignCompany($entityManager->find(Company::class, $silent));
        $entityManager->persist($other);

        $vacancyNote = $vacancy->writeNote($author, 'Vacancy note', $notedAt);
        $vacancyNote->attachToCompany($company);

        $entityManager->persist($vacancyNote);
        $entityManager->persist(Note::forCompany($author, $company, 'First', $notedAt));
        $entityManager->persist(Note::forCompany($author, $company, 'Second', $notedAt));
        $entityManager->persist(Note::forCompany($entityManager->find(User::class, $otherId), $company, 'Foreign', $notedAt));
        $entityManager->flush();

        $I->loginAsUser($email);
        $I->sendGet('/api/companies');
        $I->seeResponseCodeIs(HttpCode::OK);

        $I->assertSame([2], $I->grabDataFromResponseByJsonPath('$.items[?(@.id=="' . $noted . '")].notes_count'));
        $I->assertSame([0], $I->grabDataFromResponseByJsonPath('$.items[?(@.id=="' . $silent . '")].notes_count'));
    }

    public function collectionUnknownSortFallsBackToCreationDate(ApiTester $I): void
    {
        $email = faker()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $I->sendGet('/api/companies', ['sort' => 'bogus asc']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['created_at asc'], $I->grabDataFromResponseByJsonPath('$.meta.filters.sort'));
    }
}
