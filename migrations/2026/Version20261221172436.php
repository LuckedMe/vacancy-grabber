<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261221172436 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Contact Us messages of the users and the replies to them';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(/** @lang MySQL */'
        CREATE TABLE `user_messages` (
            `id`                  BINARY(16)   NOT NULL,
            `created_at`          DATETIME(6)  DEFAULT NULL,
            `updated_at`          DATETIME(6)  DEFAULT NULL,
            `name`                VARCHAR(100) NOT NULL,
            `email`               VARCHAR(180) NOT NULL,
            `telegram_username`   VARCHAR(255) DEFAULT NULL,
            `message`             LONGTEXT     NOT NULL,
            `delivered_to_admins` TINYINT      DEFAULT 0 NOT NULL,
            `user_id`             BINARY(16)   DEFAULT NULL,

            INDEX `fk_user_id` (`user_id`),
            INDEX `idx_delivered_to_admins` (`delivered_to_admins`),
            INDEX `idx_created_at` (`created_at`),
            INDEX `idx_updated_at` (`updated_at`),
            UNIQUE INDEX `uniq_id` (`id`),
            PRIMARY KEY (`id`)
        ) DEFAULT CHARACTER SET `utf8mb4`
        ');

        $this->addSql(/** @lang MySQL */'
        CREATE TABLE `user_message_replies` (
            `id`         BINARY(16)  NOT NULL,
            `created_at` DATETIME(6) DEFAULT NULL,
            `updated_at` DATETIME(6) DEFAULT NULL,
            `text`       LONGTEXT    NOT NULL,
            `status`     VARCHAR(10) NOT NULL,
            `error`      LONGTEXT    DEFAULT NULL,
            `message_id` BINARY(16)  NOT NULL,
            `admin_id`   BINARY(16)  DEFAULT NULL,

            INDEX `fk_message_id` (`message_id`),
            INDEX `fk_admin_id` (`admin_id`),
            INDEX `idx_created_at` (`created_at`),
            UNIQUE INDEX `uniq_id` (`id`),
            PRIMARY KEY (`id`)
        ) DEFAULT CHARACTER SET `utf8mb4`
        ');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_messages`
            ADD CONSTRAINT `FK_3B8FFA96A76ED395`
                FOREIGN KEY (`user_id`)
                REFERENCES `users` (`id`)
                ON DELETE SET NULL
        ');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_message_replies`
            ADD CONSTRAINT `FK_225431A9537A1329`
                FOREIGN KEY (`message_id`)
                REFERENCES `user_messages` (`id`)
                ON DELETE CASCADE,
            ADD CONSTRAINT `FK_225431A9642B8210`
                FOREIGN KEY (`admin_id`)
                REFERENCES `users` (`id`)
                ON DELETE SET NULL
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(/** @lang MySQL */'DROP TABLE `user_message_replies`');
        $this->addSql(/** @lang MySQL */'DROP TABLE `user_messages`');
    }
}
