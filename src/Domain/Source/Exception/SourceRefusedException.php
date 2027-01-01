<?php

declare(strict_types=1);

namespace App\Domain\Source\Exception;

use App\Domain\Shared\Exception\DomainException;

/**
 * The job site will not serve the address of a source (blocked, login needed, gone): trying again does not help.
 */
final class SourceRefusedException extends DomainException
{
}
