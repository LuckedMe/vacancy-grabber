<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Domain;

use App\Domain\User\Entity\User;
use App\Domain\User\Entity\UserRole;
use Codeception\Test\Unit;

final class UserSignUpTest extends Unit
{
    public function testASignUpIsAnInactiveRegularUser(): void
    {
        $user = User::signUp('new@example.com');

        self::assertFalse($user->isActive());
        self::assertSame([UserRole::User->value], $user->getRoles());
    }
}
