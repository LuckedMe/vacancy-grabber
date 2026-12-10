<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use App\Presentation\Shared\ControllerRequestModifier\StripTagsModifier;
use App\Presentation\Shared\ControllerRequestModifier\TrimModifier;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RegisterRequest implements ControllerRequestInterface
{
    public function __construct(
        #[TrimModifier]
        #[StripTagsModifier]
        #[Assert\Length(max: 255)]
        #[SerializedName('first_name')]
        public ?string $firstName = null,

        #[TrimModifier]
        #[StripTagsModifier]
        #[Assert\Length(max: 255)]
        #[SerializedName('last_name')]
        public ?string $lastName = null,

        #[TrimModifier]
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,

        // passwords are not trimmed: spaces can be a part of them
        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 4096)]
        public ?string $password = null,

        #[Assert\NotBlank]
        #[Assert\IdenticalTo(propertyPath: 'password', message: 'REGISTER.PASSWORDS_DIFFER')]
        #[SerializedName('password_repeat')]
        public ?string $passwordRepeat = null,

        #[Assert\NotBlank(message: 'REGISTER.CAPTCHA_FAILED')]
        #[Assert\Length(max: 2048)]
        #[SerializedName('captcha_token')]
        public ?string $captchaToken = null,
    ) {
    }
}
