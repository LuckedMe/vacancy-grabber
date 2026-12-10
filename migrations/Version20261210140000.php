<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the one-time token of a password reset link';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            ADD `password_reset_token_hash`       VARCHAR(64) DEFAULT NULL,
            ADD `password_reset_token_expires_at` DATETIME    DEFAULT NULL
        '
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            DROP `password_reset_token_hash`,
            DROP `password_reset_token_expires_at`
        '
        );
    }
}
