<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Admin;

use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function uniqid;
use function Zenstruck\Foundry\faker;

/**
 * The admin pages are server-rendered; they run in the api suite because it shares the database of the kernel.
 */
class SourceAdminCest
{
    public function urlAndGrabberAreOptional(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createAdmin(['email' => $email]);
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);

        $name = 'Manual ' . uniqid();
        $this->submit($I, '/admin/source/create', ['name' => $name, 'url' => '', 'grabber' => '']);

        $source = $this->find($I, $name);
        $I->assertNull($source->getUrl());
        $I->assertNull($source->getGrabber());

        $edit = '/admin/source/' . $source->getId() . '/edit';
        $this->submit($I, $edit, ['grabber' => SourceGrabber::Djinni->value]);
        $I->sendGet('/admin/source/list', ['filter' => ['name' => ['value' => $name]]]);
        $I->dontSeeResponseContains('/admin/source/' . $source->getId() . '/grab');

        $this->submit($I, $edit, ['grabber' => SourceGrabber::Djinni->value, 'url' => 'https://example.com/jobs']);
        $I->assertSame(SourceGrabber::Djinni, $this->find($I, $name)->getGrabber());

        $I->sendGet('/admin/source/list', ['filter' => ['name' => ['value' => $name]]]);
        $I->seeResponseContains('/admin/source/' . $source->getId() . '/grab');

        $this->submit($I, $edit, ['grabber' => '', 'url' => 'https://example.com/jobs']);
        $I->assertNull($this->find($I, $name)->getGrabber());

        $I->sendGet('/admin/source/list', ['filter' => ['name' => ['value' => $name]]]);
        $I->seeResponseContains($name);
        $I->dontSeeResponseContains('/admin/source/' . $source->getId() . '/grab');
    }

    public function descriptionIsChangedInTheAdmin(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createAdmin(['email' => $email]);
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);

        $name = 'Described ' . uniqid();
        $this->submit($I, '/admin/source/create', ['name' => $name, 'description' => 'Remote only']);
        $source = $this->find($I, $name);
        $I->assertSame('Remote only', $source->getDescription());

        $html = "<b>Senior</b> only\n<img src=x onerror=alert(1)>Remote";
        $this->submit($I, '/admin/source/' . $source->getId() . '/edit', ['description' => $html]);
        $I->assertSame("Senior only\nRemote", str_replace("\r", '', (string) $this->find($I, $name)->getDescription()));

        $this->submit($I, '/admin/source/' . $source->getId() . '/edit', ['description' => '']);
        $I->assertNull($this->find($I, $name)->getDescription());
    }

    public function laravelUkraineGrabberHasItsName(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createAdmin(['email' => $email]);
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);

        $I->sendGet('/admin/source/create');

        $I->seeResponseContains('>Laravel Ukraine</option>');
    }

    public function nameIsUniquePerUser(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createAdmin(['email' => $email]);
        $owner = $I->grabService(UserRepository::class)->findOneBy(['email' => $email]);
        $name  = 'Taken ' . uniqid();
        $I->grabService(SourceRepository::class)->save(Source::create($owner, $name, null));
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);

        $this->submit($I, '/admin/source/create', ['name' => $name, 'user' => (string) $owner->getId()]);

        $I->seeResponseCodeIsSuccessful();
        $I->seeResponseContains('You already have a source with this name');
    }

    /**
     * @param array<string, string> $values
     */
    private function submit(ApiTester $I, string $url, array $values): void
    {
        $I->sendGet($url);
        $I->seeResponseCodeIs(HttpCode::OK);

        // the fields of the admin form are prefixed with a generated name
        preg_match('~name="([^"\[]+)\[name\]"~', $I->grabResponse(), $form);
        preg_match('~name="' . $form[1] . '\[_token\]"[^>]*value="([^"]+)"~', $I->grabResponse(), $token);
        preg_match('~name="' . $form[1] . '\[name\]"[^>]*value="([^"]*)"~', $I->grabResponse(), $current);

        $I->sendPost($url . '?uniqid=' . $form[1], [$form[1] => $values + [
            'name'   => $current[1] ?? '',
            'url'    => '',
            'active' => '1',
            '_token' => $token[1],
        ]]);
    }

    private function find(ApiTester $I, string $name): Source
    {
        $I->grabService('doctrine.orm.entity_manager')->clear();
        $source = $I->grabService(SourceRepository::class)->findOneBy(['name' => $name]);
        $I->assertNotNull($source);

        return $source;
    }
}
