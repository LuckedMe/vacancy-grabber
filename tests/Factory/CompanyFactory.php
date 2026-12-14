<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Domain\Company\Entity\Company;
use Zenstruck\Foundry\Object\Instantiator;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Company>
 */
final class CompanyFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Company::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'name' => self::faker()->unique()->company(),
        ];
    }

    protected function initialize(): static
    {
        // entities have no setters: let Foundry write the private properties directly
        return $this->instantiateWith(Instantiator::withConstructor()->alwaysForce());
    }
}
