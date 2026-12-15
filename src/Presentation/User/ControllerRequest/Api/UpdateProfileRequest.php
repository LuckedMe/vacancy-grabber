<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use App\Presentation\Shared\ControllerRequestModifier\StripTagsModifier;
use App\Presentation\Shared\ControllerRequestModifier\TrimModifier;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateProfileRequest implements ControllerRequestInterface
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

        #[TrimModifier]
        #[StripTagsModifier]
        #[Assert\Length(max: 255)]
        #[SerializedName('telegram_username')]
        public ?string $telegramUsername = null,

        #[Assert\NotNull]
        #[SerializedName('telegram_notifications_enabled')]
        public ?bool $telegramNotificationsEnabled = null,

        // not trimmed: spaces can be a part of a password
        #[Assert\Length(max: 4096)]
        #[SerializedName('current_password')]
        public ?string $currentPassword = null,

        // optional: a client that does not send it keeps the stored one
        #[TrimModifier]
        #[Assert\Length(max: 10)]
        public ?string $locale = null,
    ) {
    }
}
