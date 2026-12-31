<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231170357 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `sources`
            CHANGE `grabber` `grabber` VARCHAR(255) DEFAULT \'dou\'
        '
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `sources`
            CHANGE `grabber` `grabber` VARCHAR(255) DEFAULT \'dou\' NOT NULL
        '
        );
    }
}
