<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260728231846 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE `link` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `uuid` binary(16) NOT NULL,
            `username` varchar(255) NOT NULL,
            `code` varchar(255) NOT NULL,
            `createdAt` datetime NOT NULL,
            `user` int(11) unsigned DEFAULT NULL,
            `sub` binary(16) DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uuid` (`uuid`),
            UNIQUE KEY `code` (`code`)
            ) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
            SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
    }
}
