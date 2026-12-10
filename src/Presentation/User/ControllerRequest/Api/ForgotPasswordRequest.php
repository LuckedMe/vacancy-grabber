<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use App\Presentation\Shared\ControllerRequestModifier\TrimModifier;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ForgotPasswordRequest implements ControllerRequestInterface
{
    public function __construct(
        #[TrimModifier]
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,

        #[Assert\NotBlank(message: 'REGISTER.CAPTCHA_FAILED')]
        #[Assert\Length(max: 2048)]
        #[SerializedName('captcha_token')]
        public ?string $captchaToken = null,
    ) {
    }
}
