<?php

declare(strict_types=1);

namespace App\Domain\Source\Entity;

use App\Domain\Shared\EnumValuesTrait;

enum SourceGrabber: string
{
    use EnumValuesTrait;

    case Dou            = 'dou';
    case Djinni         = 'djinni';
    case LaravelUkraine = 'laravel-ukraine';
}
