<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260515204333 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE car (id INT AUTO_INCREMENT NOT NULL, brand VARCHAR(100) NOT NULL, model VARCHAR(100) NOT NULL, year INT NOT NULL, vin VARCHAR(50) DEFAULT NULL, mileage INT DEFAULT NULL, fuel_type VARCHAR(50) DEFAULT NULL, transmission VARCHAR(50) DEFAULT NULL, drive_type VARCHAR(50) DEFAULT NULL, engine_volume DOUBLE PRECISION DEFAULT NULL, power_hp INT DEFAULT NULL, body_type VARCHAR(50) DEFAULT NULL, color VARCHAR(50) DEFAULT NULL, price DOUBLE PRECISION NOT NULL, currency VARCHAR(10) NOT NULL, arrival_date DATETIME NOT NULL, status VARCHAR(50) NOT NULL, location VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE car');
    }
}
