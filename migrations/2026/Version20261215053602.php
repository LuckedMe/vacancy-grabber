<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215053602 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the language of a user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            /** @lang MySQL */
            '
            ALTER TABLE `users`
                ADD `locale` VARCHAR(10) DEFAULT \'en_GB\' NOT NULL
        '
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            /** @lang MySQL */
            '
            ALTER TABLE `users`
                DROP `locale`
        '
        );
    }
}
