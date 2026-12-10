<?php

declare(strict_types=1);

namespace App\Tests\Support\Fake;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Answers both the login and the content requests of the CMS client.
 */
final class FakeCmsHttpClient extends MockHttpClient
{
    public function __construct()
    {
        parent::__construct(
            static fn (): MockResponse => new MockResponse('{"token":"t","refresh_token":"r","refresh_token_expiration":2000000000}'),
            'https://cms.test/',
        );
    }
}
