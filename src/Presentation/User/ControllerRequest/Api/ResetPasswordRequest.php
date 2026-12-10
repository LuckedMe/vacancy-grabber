<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ResetPasswordRequest implements ControllerRequestInterface
{
    public function __construct(
        #[Assert\NotBlank(message: 'PASSWORD_RESET.INVALID_LINK')]
        #[Assert\Length(max: 255)]
        public ?string $token = null,

        // passwords are not trimmed: spaces can be a part of them
        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 4096)]
        public ?string $password = null,

        #[Assert\NotBlank]
        #[Assert\IdenticalTo(propertyPath: 'password', message: 'REGISTER.PASSWORDS_DIFFER')]
        #[SerializedName('password_repeat')]
        public ?string $passwordRepeat = null,
    ) {
    }
}
