<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\User\ContactPublisher;
use App\Application\User\Message\Command\PostContactCommand;
use App\Application\User\MessageHandler\Command\PostContactHandler;
use Codeception\Test\Unit;

final class PostContactHandlerTest extends Unit
{
    public function testTheContactIsPublished(): void
    {
        $publisher = $this->createMock(ContactPublisher::class);
        $publisher->expects($this->once())
            ->method('publish')
            ->with('Ann Lee', 'ann@example.com', 'Hello', 'ann_lee');

        new PostContactHandler($publisher)(new PostContactCommand('Ann Lee', 'ann@example.com', 'Hello', 'ann_lee'));
    }
}
