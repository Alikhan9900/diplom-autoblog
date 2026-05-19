<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260519183519 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE car_lot (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, city VARCHAR(100) NOT NULL, address VARCHAR(255) NOT NULL, phone VARCHAR(50) DEFAULT NULL, working_hours VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE car ADD car_lot_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE car ADD CONSTRAINT FK_773DE69DB0A34905 FOREIGN KEY (car_lot_id) REFERENCES car_lot (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_773DE69DB0A34905 ON car (car_lot_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE car_lot');
        $this->addSql('ALTER TABLE car DROP FOREIGN KEY FK_773DE69DB0A34905');
        $this->addSql('DROP INDEX IDX_773DE69DB0A34905 ON car');
        $this->addSql('ALTER TABLE car DROP car_lot_id');
    }
}
