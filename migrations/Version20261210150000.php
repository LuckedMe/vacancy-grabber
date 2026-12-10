<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remember which Telegram chats users connected themselves';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            ADD `is_telegram_chat_verified` TINYINT(1) DEFAULT 0 NOT NULL
        '
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
        /** @lang MySQL */ '
        ALTER TABLE `users`
            DROP `is_telegram_chat_verified`
        '
        );
    }
}
