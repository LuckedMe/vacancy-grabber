<?php

declare(strict_types=1);

namespace App\Infrastructure\Captcha;

use App\Application\Security\CaptchaVerifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function array_filter;

/**
 * Cloudflare Turnstile, https://developers.cloudflare.com/turnstile/get-started/server-side-validation/.
 */
final readonly class TurnstileCaptchaVerifier implements CaptchaVerifier
{
    private const string URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire('%env(string:TURNSTILE_SECRET_KEY)%')]
        private string $secretKey,
    ) {
    }

    public function verify(string $token, ?string $ip): bool
    {
        if ($this->secretKey === '') {
            $this->logger->error('TURNSTILE_SECRET_KEY is not set, sign-up is refused');

            return false;
        }

        try {
            $data = $this->httpClient->request('POST', self::URL, [
                'body'    => array_filter(['secret' => $this->secretKey, 'response' => $token, 'remoteip' => $ip]),
                'timeout' => 10,
            ])->toArray();
        } catch (ExceptionInterface $e) {
            $this->logger->warning('Could not verify the CAPTCHA with Cloudflare', ['exception' => $e]);

            return false;
        }

        return ($data['success'] ?? false) === true;
    }
}
