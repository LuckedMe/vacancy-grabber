<?php

declare(strict_types=1);

namespace App\Infrastructure\SourceGrabber;

use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Exception\SourceRefusedException;
use App\Domain\Source\Grabber\Grabber;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;

use function in_array;

/**
 * Tells a refusal of the site apart from a failure that a later try may get past.
 * Not a service of its own: TaggedGrabberProvider wraps each grabber in it.
 */
#[Exclude]
final readonly class RefusalAwareGrabber implements Grabber
{
    private const array REFUSALS = [401, 403, 404, 410];

    public function __construct(
        private Grabber $grabber,
    ) {
    }

    public function getGrabber(): SourceGrabber
    {
        return $this->grabber->getGrabber();
    }

    public function grab(string $url): array
    {
        try {
            return $this->grabber->grab($url);
        } catch (ClientExceptionInterface $e) {
            if (!in_array($e->getResponse()->getStatusCode(), self::REFUSALS, true)) {
                throw $e;
            }

            throw new SourceRefusedException($e->getMessage(), previous: $e);
        }
    }
}
