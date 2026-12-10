<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Infrastructure\Captcha\TurnstileCaptchaVerifier;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function parse_str;

final class TurnstileCaptchaVerifierTest extends Unit
{
    public function testAsksCloudflareWithTheSecretTokenAndIp(): void
    {
        $sent   = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$sent) {
            parse_str($options['body'], $body);
            $sent = [$method, $url, $body];

            return new MockResponse('{"success":true}');
        });

        self::assertTrue((new TurnstileCaptchaVerifier($client, new NullLogger(), 'secret'))->verify('token', '203.0.113.1'));
        self::assertSame('POST', $sent[0]);
        self::assertSame('https://challenges.cloudflare.com/turnstile/v0/siteverify', $sent[1]);
        self::assertSame(['secret' => 'secret', 'response' => 'token', 'remoteip' => '203.0.113.1'], $sent[2]);
    }

    public function testRejectedToken(): void
    {
        $client = new MockHttpClient(new MockResponse('{"success":false}'));

        self::assertFalse((new TurnstileCaptchaVerifier($client, new NullLogger(), 'secret'))->verify('token', null));
    }

    public function testUnreachableCloudflareRejects(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['error' => 'timeout']));

        self::assertFalse((new TurnstileCaptchaVerifier($client, new NullLogger(), 'secret'))->verify('token', null));
    }

    public function testMissingSecretRejectsWithoutAsking(): void
    {
        $client = new MockHttpClient(static function (): never {
            self::fail('No request is expected without a secret');
        });

        self::assertFalse((new TurnstileCaptchaVerifier($client, new NullLogger(), ''))->verify('token', null));
    }
}
