<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\CompanyNote;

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

use function str_starts_with;
use function Zenstruck\Foundry\faker;

class CompanyNoteCest
{
    private string $email;

    private Uuid $userId;

    private Uuid $companyId;

    public function _before(ApiTester $I): void
    {
        $this->email     = faker()->unique()->safeEmail();
        $this->userId    = UserFactory::createUser(['email' => $this->email])->getId();
        $this->companyId = CompanyFactory::createOne()->getId();
    }

    public function createSuccess(ApiTester $I): void
    {
        $I->loginAsUser($this->email);

        $noteId = $this->createNote($I, $this->companyId, '<b>Fast</b> answer');

        $I->assertSame('Fast answer', $I->grabDataFromResponseByJsonPath('$.description')[0]);
        $I->assertTrue(str_starts_with($I->grabDataFromResponseByJsonPath('$.noted_at')[0], '2026-12-14'));

        $note = $this->findNote($I, $noteId);
        $I->assertSame((string) $this->companyId, (string) $note->getCompany()?->getId());
        $I->assertSame((string) $this->userId, (string) $note->getUser()?->getId());
        $I->assertNull($note->getVacancy());
    }

    public function createUnauthorizedFailed(ApiTester $I): void
    {
        $I->sendPost($this->url($this->companyId), ['noted_at' => '2026-12-14', 'description' => 'x']);

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function createUnknownCompanyFailed(ApiTester $I): void
    {
        $I->loginAsUser($this->email);

        $I->sendPost($this->url(Uuid::v7()), ['noted_at' => '2026-12-14', 'description' => 'x']);

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->seeResponseContains('Company not found');
    }

    public function createInvalidFailed(ApiTester $I): void
    {
        $I->loginAsUser($this->email);

        $I->sendPost($this->url($this->companyId), []);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);

        // only tags: nothing is left after they are stripped
        $I->sendPost($this->url($this->companyId), ['noted_at' => '2026-12-14', 'description' => '<br>']);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);

        $I->assertSame([], $this->notesOf($I, $this->userId));
    }

    public function collectionSuccess(ApiTester $I): void
    {
        $otherUserId    = UserFactory::createUser()->getId();
        $otherCompanyId = CompanyFactory::createOne()->getId();

        $ownId = $this->storeNote($I, $this->userId, $this->companyId);
        $this->storeNote($I, $this->userId, $otherCompanyId);
        $this->storeNote($I, $this->userId, $this->companyId, onVacancy: true);
        $this->storeNote($I, $otherUserId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendGet($this->url($this->companyId));

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$ownId], $I->grabDataFromResponseByJsonPath('$.items[*].id'));
        $I->assertSame([1], $I->grabDataFromResponseByJsonPath('$.meta.paginator.total'));
    }

    public function collectionUnknownCompanyFailed(ApiTester $I): void
    {
        $I->loginAsUser($this->email);
        $I->sendGet($this->url(Uuid::v7()));

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function detailsSuccess(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendGet($this->url($this->companyId, $noteId));

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame([$noteId], $I->grabDataFromResponseByJsonPath('$.id'));
        $I->assertSame(['Company note'], $I->grabDataFromResponseByJsonPath('$.description'));
        $I->assertTrue(str_starts_with($I->grabDataFromResponseByJsonPath('$.noted_at')[0], '2026-12-01'));
    }

    public function detailsForeignFailed(ApiTester $I): void
    {
        $foreign = $this->foreignNotes($I);

        $I->loginAsUser($this->email);

        foreach ($foreign as $noteId) {
            $I->sendGet($this->url($this->companyId, $noteId));
            $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        }
    }

    public function updateSuccess(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendPut($this->url($this->companyId, $noteId), ['noted_at' => '2026-12-10', 'description' => 'Rewritten']);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(['Rewritten'], $I->grabDataFromResponseByJsonPath('$.description'));
        $I->assertSame('2026-12-10', $this->findNote($I, $noteId)->getNotedAt()->format('Y-m-d'));
    }

    public function patchSuccess(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendPatch($this->url($this->companyId, $noteId), ['properties' => ['description'], 'description' => 'New']);

        $I->seeResponseCodeIs(HttpCode::OK);
        $note = $this->findNote($I, $noteId);
        $I->assertSame('New', $note->getDescription());
        $I->assertSame('2026-12-01', $note->getNotedAt()->format('Y-m-d'));
    }

    public function patchUnknownPropertyFailed(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);

        // "user_id" is a field of the command, "nonsense" is not
        foreach (['user_id', 'nonsense'] as $property) {
            $I->sendPatch($this->url($this->companyId, $noteId), ['properties' => [$property]]);
            $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        }
    }

    public function patchEmptyValueFailed(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);

        $payloads = [
            ['properties' => ['description'], 'description' => '<br>'],
            ['properties' => ['description'], 'description' => ''],
            ['properties' => ['description']],
            ['properties' => ['noted_at']],
        ];

        foreach ($payloads as $payload) {
            $I->sendPatch($this->url($this->companyId, $noteId), $payload);
            $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        }

        $note = $this->findNote($I, $noteId);
        $I->assertSame('Company note', $note->getDescription());
        $I->assertSame('2026-12-01', $note->getNotedAt()?->format('Y-m-d'));
    }

    public function patchNullPropertiesFailed(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendPatch($this->url($this->companyId, $noteId), ['properties' => null]);

        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
    }

    public function deleteSuccess(ApiTester $I): void
    {
        $noteId = $this->storeNote($I, $this->userId, $this->companyId);

        $I->loginAsUser($this->email);
        $I->sendDelete($this->url($this->companyId, $noteId));

        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->assertNull($this->findNote($I, $noteId));
    }

    public function changeForeignFailed(ApiTester $I): void
    {
        $foreign = $this->foreignNotes($I);

        $I->loginAsUser($this->email);

        foreach ($foreign as $noteId) {
            $description = $this->findNote($I, $noteId)->getDescription();

            $I->sendPut($this->url($this->companyId, $noteId), ['noted_at' => '2026-12-10', 'description' => 'Hijacked']);
            $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
            $I->sendPatch($this->url($this->companyId, $noteId), ['properties' => ['description'], 'description' => 'Hijacked']);
            $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
            $I->sendDelete($this->url($this->companyId, $noteId));
            $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

            $I->assertSame($description, $this->findNote($I, $noteId)?->getDescription());
        }
    }

    private function url(Uuid $companyId, ?string $noteId = null): string
    {
        return '/api/companies/' . $companyId . '/notes' . ($noteId === null ? '' : '/' . $noteId);
    }

    private function createNote(ApiTester $I, Uuid $companyId, string $description = 'Note text'): string
    {
        $I->sendPost($this->url($companyId), ['noted_at' => '2026-12-14', 'description' => $description]);
        $I->seeResponseCodeIs(HttpCode::CREATED);

        return $I->grabDataFromResponseByJsonPath('$.id')[0];
    }

    /**
     * Notes that must be out of reach on $this->companyId for the logged in user.
     *
     * @return list<string> another user's, another company's and a vacancy's note
     */
    private function foreignNotes(ApiTester $I): array
    {
        return [
            $this->storeNote($I, UserFactory::createUser()->getId(), $this->companyId),
            $this->storeNote($I, $this->userId, CompanyFactory::createOne()->getId()),
            $this->storeNote($I, $this->userId, $this->companyId, onVacancy: true),
        ];
    }

    private function storeNote(ApiTester $I, Uuid $userId, Uuid $companyId, bool $onVacancy = false): string
    {
        $entityManager = $I->grabService('doctrine.orm.entity_manager');
        $author        = $entityManager->find(User::class, $userId);
        $company       = $entityManager->find(Company::class, $companyId);
        $notedAt       = new DateTimeImmutable('2026-12-01');

        if ($onVacancy) {
            $vacancy = new Vacancy();
            $vacancy->assignTo($author);
            $entityManager->persist($vacancy);
            $note = $vacancy->writeNote($author, 'Vacancy note', $notedAt);
            $note->attachToCompany($company);
        } else {
            $note = Note::forCompany($author, $company, 'Company note', $notedAt);
        }

        $entityManager->persist($note);
        $entityManager->flush();

        return (string) $note->getId();
    }

    /** Reads the database again, not what the request left in the identity map. */
    private function findNote(ApiTester $I, string $noteId): ?Note
    {
        $entityManager = $I->grabService('doctrine.orm.entity_manager');
        $entityManager->clear();

        return $entityManager->find(Note::class, Uuid::fromString($noteId));
    }

    /** @return list<Note> */
    private function notesOf(ApiTester $I, Uuid $userId): array
    {
        return $I->grabService('doctrine.orm.entity_manager')->getRepository(Note::class)->findAllByUserId($userId);
    }
}
