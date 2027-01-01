<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101194029 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Deactivate the Laravel Ukraine sources: the site refuses the requests of the server';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ "
        UPDATE `sources`
        SET `active` = 0
        WHERE `grabber` = 'laravel-ukraine'
        "
        );
    }

    public function down(Schema $schema): void
    {
        // which sources were active before is not known
    }
}
