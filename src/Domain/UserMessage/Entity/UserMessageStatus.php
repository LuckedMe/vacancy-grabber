<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Entity;

enum UserMessageStatus: string
{
    /** Incoming: stored, no admin has it yet. */
    case Saved = 'saved';

    /** Incoming: at least one admin got it in Telegram. */
    case Delivered = 'delivered';

    /** Outgoing: the bot delivered it to the user. */
    case Sent = 'sent';

    /** Outgoing: Telegram refused it, the error is kept. */
    case Failed = 'failed';
}
