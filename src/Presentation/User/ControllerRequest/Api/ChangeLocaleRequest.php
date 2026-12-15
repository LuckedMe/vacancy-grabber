<?php

declare(strict_types=1);

namespace App\Presentation\User\ControllerRequest\Api;

use App\Presentation\Shared\ControllerRequest\ControllerRequestInterface;
use App\Presentation\Shared\ControllerRequestModifier\TrimModifier;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangeLocaleRequest implements ControllerRequestInterface
{
    public function __construct(
        #[TrimModifier]
        #[Assert\NotBlank]
        #[Assert\Length(max: 10)]
        public ?string $locale = null,
    ) {
    }
}
