<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Entity;

enum UserMessageDirection: string
{
    /** Written by the user (Contact Us form). */
    case FromUser = 'from_user';

    /** Written by an admin and sent through the Telegram bot. */
    case ToUser = 'to_user';
}
