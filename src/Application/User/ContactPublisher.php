<?php

declare(strict_types=1);

namespace App\Application\User;

use RuntimeException;

/**
 * Port for handing a contact message over to the site's editors, implemented in Infrastructure.
 */
interface ContactPublisher
{
    /**
     * @throws RuntimeException when the message is rejected or the receiver can not be reached
     */
    public function publish(string $name, string $email, string $message, ?string $telegramUsername): void;
}
