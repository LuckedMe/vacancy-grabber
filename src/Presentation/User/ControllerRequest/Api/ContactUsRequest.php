<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use App\Presentation\Shared\ControllerRequestModifier\StripTagsModifier;
use App\Presentation\Shared\ControllerRequestModifier\TrimModifier;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContactUsRequest implements ControllerRequestInterface
{
    public function __construct(
        #[TrimModifier]
        #[StripTagsModifier]
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public ?string $name = null,

        #[TrimModifier]
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public ?string $email = null,

        // tags are kept: the text is sent to Telegram as plain text, exactly as typed
        #[TrimModifier]
        #[Assert\NotBlank]
        #[Assert\Length(max: 2000)]
        public ?string $message = null,

        // optional: "name", "@name" or a "t.me/name" link
        #[TrimModifier]
        #[Assert\Regex(pattern: '~^(@|(https?://)?t\.me/)?[a-z0-9_]{4,32}$~iD', message: 'CONTACT.TELEGRAM_USERNAME_INVALID')]
        #[SerializedName('telegram_username')]
        public ?string $telegramUsername = null,

        #[Assert\NotBlank(message: 'CONTACT.CAPTCHA_FAILED')]
        #[Assert\Length(max: 2048)]
        #[SerializedName('captcha_token')]
        public ?string $captchaToken = null,
    ) {
    }
}
