<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202164924 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE measurement (id INT AUTO_INCREMENT NOT NULL, measured_at DATE NOT NULL, value NUMERIC(12, 2) NOT NULL, note VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, workbook_id INT NOT NULL, INDEX IDX_2CE0D81144689220 (workbook_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, privacy_accepted_at DATETIME NOT NULL, created_at DATETIME NOT NULL, last_login_at DATETIME DEFAULT NULL, failed_login_attempts SMALLINT DEFAULT 0 NOT NULL, locked_until DATETIME DEFAULT NULL, reset_token_hash VARCHAR(255) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE workbook (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(100) NOT NULL, unit VARCHAR(20) DEFAULT NULL, target_value NUMERIC(12, 2) DEFAULT NULL, is_public TINYINT DEFAULT 0 NOT NULL, share_token VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, owner_id INT NOT NULL, UNIQUE INDEX UNIQ_FCE0ED57D6594DD6 (share_token), INDEX IDX_FCE0ED577E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE measurement ADD CONSTRAINT FK_2CE0D81144689220 FOREIGN KEY (workbook_id) REFERENCES workbook (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE workbook ADD CONSTRAINT FK_FCE0ED577E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE measurement DROP FOREIGN KEY FK_2CE0D81144689220');
        $this->addSql('ALTER TABLE workbook DROP FOREIGN KEY FK_FCE0ED577E3C61F9');
        $this->addSql('DROP TABLE measurement');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE workbook');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
