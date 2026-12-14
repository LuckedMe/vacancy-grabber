<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Note;

use App\Domain\Company\Entity\Company;
use App\Domain\Note\Entity\Note;
use App\Domain\User\Entity\User;
use App\Domain\Vacancy\Entity\Vacancy;
use App\Tests\Factory\CompanyFactory;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

use function sort;
use function Zenstruck\Foundry\faker;

/** A company's notes are the notes about it and the notes on its vacancies. */
class CompanyFilterCest
{
    private Uuid $userId;

    /** @var Uuid has a note about the company only */
    private Uuid $aboutId;

    /** @var Uuid has a note on its vacancy only */
    private Uuid $viaVacancyId;

    private string $aboutNoteId;

    private string $vacancyNoteId;

    public function _before(ApiTester $I): void
    {
        $email        = faker()->unique()->safeEmail();
        $this->userId = UserFactory::createUser(['email' => $email])->getId();

        $this->aboutId      = CompanyFactory::createOne()->getId();
        $this->viaVacancyId = CompanyFactory::createOne()->getId();
        $withoutNotesId     = CompanyFactory::createOne()->getId();

        $em   = $I->grabService('doctrine.orm.entity_manager');
        $user = $em->find(User::class, $this->userId);
        $date = new DateTimeImmutable('2026-12-01');

        $vacancies = [];

        // the summary lists only companies the user has a vacancy at
        foreach ([$this->aboutId, $this->viaVacancyId, $withoutNotesId] as $companyId) {
            $vacancy = new Vacancy();
            $vacancy->assignTo($user);
            $vacancy->assignCompany($em->find(Company::class, $companyId));
            $em->persist($vacancy);
            $vacancies[(string) $companyId] = $vacancy;
        }

        $about = Note::forCompany($user, $em->find(Company::class, $this->aboutId), 'About the company', $date);
        $onJob = $vacancies[(string) $this->viaVacancyId]->writeNote($user, 'On the vacancy', $date);
        $em->persist($about);
        $em->persist($onJob);
        $em->flush();

        $this->aboutNoteId   = (string) $about->getId();
        $this->vacancyNoteId = (string) $onJob->getId();

        $I->loginAsUser($email);
    }

    public function summaryListsCompaniesWithEitherKindOfNote(ApiTester $I): void
    {
        $I->sendGet('/api/companies/summary', ['with_note_only' => true]);
        $I->seeResponseCodeIs(HttpCode::OK);

        $expected = [(string) $this->aboutId, (string) $this->viaVacancyId];
        $actual   = $I->grabDataFromResponseByJsonPath('$.items[*].id');
        sort($expected);
        sort($actual);

        $I->assertSame($expected, $actual);
    }

    public function filterFindsNoteAboutTheCompany(ApiTester $I): void
    {
        $I->sendGet('/api/notes', ['company' => (string) $this->aboutId]);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$this->aboutNoteId], $I->grabDataFromResponseByJsonPath('$.items[*].id'));
    }

    public function filterFindsNoteOnTheCompanyVacancy(ApiTester $I): void
    {
        $I->sendGet('/api/notes', ['company' => (string) $this->viaVacancyId]);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$this->vacancyNoteId], $I->grabDataFromResponseByJsonPath('$.items[*].id'));
    }

    /** Only the admin can set both: the note is a vacancy note, so it is not counted twice. */
    public function noteWithVacancyAndCompanyIsCountedAsVacancyNoteOnly(ApiTester $I): void
    {
        $em   = $I->grabService('doctrine.orm.entity_manager');
        $note = $em->find(Note::class, Uuid::fromString($this->vacancyNoteId));
        $note->attachToCompany($em->find(Company::class, $this->viaVacancyId));
        $em->flush();

        $I->sendGet('/api/vacancies', ['company' => (string) $this->viaVacancyId]);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([1], $I->grabDataFromResponseByJsonPath('$.items[*].notes_count'));
        $I->assertEquals([0], $I->grabDataFromResponseByJsonPath('$.items[*].company_notes_count'));
    }
}
