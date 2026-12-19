<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

class FaqCest
{
    public function _before(ApiTester $I): void
    {
        // the public API is limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function aGuestGetsTheQuestionsOfAFaq(ApiTester $I): void
    {
        $I->sendGet('/api/cms/faqs/general');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'title' => 'Questions',
            'items' => [
                ['title' => 'Is it free?', 'content' => '<p>Yes.</p>'],
                ['title' => 'Which sites?', 'content' => '<p>Djinni and DOU.</p>'],
            ],
        ]);
    }

    public function theFaqComesInTheLanguageOfThePage(ApiTester $I): void
    {
        $I->haveHttpHeader('X-Locale', 'uk_UA');
        $I->sendGet('/api/cms/faqs/general');

        $I->seeResponseContainsJson(['title' => 'Questions-uk_UA']);
    }

    public function anUnknownFaqIsNotFound(ApiTester $I): void
    {
        $I->sendGet('/api/cms/faqs/missing');

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->seeResponseContainsJson(['code' => HttpCode::NOT_FOUND]);
    }

    public function aFailureOfTheCmsIsABadGateway(ApiTester $I): void
    {
        $I->sendGet('/api/cms/faqs/broken');

        $I->seeResponseCodeIs(HttpCode::BAD_GATEWAY);
        $I->seeResponseContainsJson(['code' => HttpCode::BAD_GATEWAY]);
        // nothing of the CMS answer reaches the visitor
        $I->dontSeeResponseContains('secret detail');
    }

    /** The slug becomes part of the address asked of the CMS, with the token of the site. */
    #[DataProvider('unsafeIds')]
    public function aSlugThatCouldChangeTheCmsAddressIsRefused(ApiTester $I, Example $example): void
    {
        $I->sendGet('/api/cms/faqs/' . $example['id']);

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->dontSeeResponseContains('Questions');
    }

    protected function unsafeIds(): array
    {
        return [
            ['id' => '..%2Fpages%2Fcontact-us'],
            ['id' => 'general%3Fa=1'],
            ['id' => str_repeat('a', 256)],
        ];
    }
}
