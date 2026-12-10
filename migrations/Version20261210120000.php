<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add one-time Telegram link code to users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            ADD `telegram_username_self_entered` TINYINT(1)   DEFAULT 0 NOT NULL,
            ADD `telegram_link_code_hash`        VARCHAR(64)  DEFAULT NULL,
            ADD `telegram_link_code_expires_at`  DATETIME     DEFAULT NULL
        '
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            DROP `telegram_username_self_entered`,
            DROP `telegram_link_code_hash`,
            DROP `telegram_link_code_expires_at`
        '
        );
    }
}
