<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * From "a message with replies" to "a conversation with messages in both directions".
 *
 * A user gets one conversation with all their messages; every message of a visitor without an account gets its own.
 * The replies become outgoing messages of the conversation.
 */
final class Version20261221190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Conversations of the Contact Us messages, replies become outgoing messages';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(/** @lang MySQL */'
        CREATE TABLE `user_conversations` (
            `id`                BINARY(16)   NOT NULL,
            `created_at`        DATETIME(6)  DEFAULT NULL,
            `updated_at`        DATETIME(6)  DEFAULT NULL,
            `name`              VARCHAR(100) NOT NULL,
            `email`             VARCHAR(180) NOT NULL,
            `telegram_username` VARCHAR(255) DEFAULT NULL,
            `last_message_at`   DATETIME(6)  DEFAULT NULL,
            `user_id`           BINARY(16)   DEFAULT NULL,

            INDEX `idx_last_message_at` (`last_message_at`),
            INDEX `idx_created_at` (`created_at`),
            INDEX `idx_updated_at` (`updated_at`),
            UNIQUE INDEX `uniq_id` (`id`),
            UNIQUE INDEX `uniq_user_id` (`user_id`),
            PRIMARY KEY (`id`)
        ) DEFAULT CHARACTER SET `utf8mb4`
        ');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_messages`
            CHANGE `message` `text` LONGTEXT NOT NULL,
            ADD `conversation_id` BINARY(16)  DEFAULT NULL,
            ADD `direction`       VARCHAR(10) DEFAULT NULL,
            ADD `status`          VARCHAR(10) DEFAULT NULL,
            ADD `error`           LONGTEXT    DEFAULT NULL,
            ADD `admin_id`        BINARY(16)  DEFAULT NULL,
            ADD `reply_to_id`     BINARY(16)  DEFAULT NULL
        ');

        // a conversation per user, with the contact data of their newest message
        $this->addSql(/** @lang MySQL */'
        INSERT INTO `user_conversations` (`id`, `user_id`, `name`, `email`, `telegram_username`, `last_message_at`, `created_at`, `updated_at`)
        SELECT UNHEX(REPLACE(UUID(), \'-\', \'\')), `t`.`user_id`, `t`.`name`, `t`.`email`, `t`.`telegram_username`, `t`.`created_at`, `t`.`created_at`, `t`.`created_at`
        FROM (
            SELECT
                `m`.*,
                ROW_NUMBER() OVER (PARTITION BY `m`.`user_id` ORDER BY `m`.`created_at` DESC, `m`.`id` DESC) AS `rn`
            FROM `user_messages` `m`
            WHERE `m`.`user_id` IS NOT NULL
        ) `t`
        WHERE `t`.`rn` = 1
        ');

        $this->addSql(/** @lang MySQL */'
        UPDATE `user_messages` `m`
            INNER JOIN `user_conversations` `c` ON `c`.`user_id` = `m`.`user_id`
        SET `m`.`conversation_id` = `c`.`id`
        WHERE `m`.`user_id` IS NOT NULL
        ');

        // a conversation per message of a visitor
        $this->addSql(/** @lang MySQL */'
        UPDATE `user_messages`
        SET `conversation_id` = UNHEX(REPLACE(UUID(), \'-\', \'\'))
        WHERE `user_id` IS NULL
        ');

        $this->addSql(/** @lang MySQL */'
        INSERT INTO `user_conversations` (`id`, `user_id`, `name`, `email`, `telegram_username`, `last_message_at`, `created_at`, `updated_at`)
        SELECT `conversation_id`, NULL, `name`, `email`, `telegram_username`, `created_at`, `created_at`, `created_at`
        FROM `user_messages`
        WHERE `user_id` IS NULL
        ');

        $this->addSql(/** @lang MySQL */'
        UPDATE `user_messages`
        SET `direction` = \'from_user\',
            `status`    = IF(`delivered_to_admins` = 1, \'delivered\', \'saved\')
        ');

        // the replies are outgoing messages that answer their message
        $this->addSql(/** @lang MySQL */'
        INSERT INTO `user_messages` (`id`, `created_at`, `updated_at`, `conversation_id`, `direction`, `text`, `status`, `error`, `admin_id`, `reply_to_id`, `name`, `email`, `delivered_to_admins`)
        SELECT UNHEX(REPLACE(UUID(), \'-\', \'\')), `r`.`created_at`, `r`.`updated_at`, `m`.`conversation_id`, \'to_user\', `r`.`text`, `r`.`status`, `r`.`error`, `r`.`admin_id`, `m`.`id`, \'\', \'\', 0
        FROM `user_message_replies` `r`
            INNER JOIN `user_messages` `m` ON `m`.`id` = `r`.`message_id`
        ');

        $this->addSql(/** @lang MySQL */'
        UPDATE `user_conversations` `c`
        SET `c`.`last_message_at` = (
            SELECT MAX(`m`.`created_at`) FROM `user_messages` `m` WHERE `m`.`conversation_id` = `c`.`id`
        )
        ');

        $this->addSql(/** @lang MySQL */'DROP TABLE `user_message_replies`');

        $this->addSql(/** @lang MySQL */'ALTER TABLE `user_messages` DROP FOREIGN KEY `FK_3B8FFA96A76ED395`');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_messages`
            DROP INDEX `fk_user_id`,
            DROP INDEX `idx_delivered_to_admins`,
            DROP `user_id`,
            DROP `name`,
            DROP `email`,
            DROP `telegram_username`,
            DROP `delivered_to_admins`,
            MODIFY `conversation_id` BINARY(16)  NOT NULL,
            MODIFY `direction`       VARCHAR(10) NOT NULL,
            MODIFY `status`          VARCHAR(10) NOT NULL,
            ADD INDEX `fk_conversation_id` (`conversation_id`),
            ADD INDEX `fk_admin_id` (`admin_id`),
            ADD INDEX `fk_reply_to_id` (`reply_to_id`),
            ADD INDEX `idx_direction` (`direction`),
            ADD INDEX `idx_status` (`status`)
        ');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_conversations`
            ADD CONSTRAINT `FK_user_conversations_user`
                FOREIGN KEY (`user_id`)
                REFERENCES `users` (`id`)
                ON DELETE SET NULL
        ');

        $this->addSql(/** @lang MySQL */'
        ALTER TABLE `user_messages`
            ADD CONSTRAINT `FK_user_messages_conversation`
                FOREIGN KEY (`conversation_id`)
                REFERENCES `user_conversations` (`id`)
                ON DELETE CASCADE,
            ADD CONSTRAINT `FK_user_messages_admin`
                FOREIGN KEY (`admin_id`)
                REFERENCES `users` (`id`)
                ON DELETE SET NULL,
            ADD CONSTRAINT `FK_user_messages_reply_to`
                FOREIGN KEY (`reply_to_id`)
                REFERENCES `user_messages` (`id`)
                ON DELETE SET NULL
        ');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The conversations cannot be split back into messages and replies.');
    }
}
