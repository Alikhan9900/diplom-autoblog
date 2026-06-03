<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260603212107 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE saved_car_search (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(150) NOT NULL, brand VARCHAR(100) DEFAULT NULL, model VARCHAR(100) DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, fuel_type VARCHAR(50) DEFAULT NULL, transmission VARCHAR(50) DEFAULT NULL, drive_type VARCHAR(50) DEFAULT NULL, body_type VARCHAR(50) DEFAULT NULL, color VARCHAR(50) DEFAULT NULL, year_from INT DEFAULT NULL, year_to INT DEFAULT NULL, price_from DOUBLE PRECISION DEFAULT NULL, price_to DOUBLE PRECISION DEFAULT NULL, mileage_from INT DEFAULT NULL, mileage_to INT DEFAULT NULL, engine_volume_from DOUBLE PRECISION DEFAULT NULL, engine_volume_to DOUBLE PRECISION DEFAULT NULL, power_hp_from INT DEFAULT NULL, power_hp_to INT DEFAULT NULL, email_notifications_enabled TINYINT NOT NULL, last_notified_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, user_id INT NOT NULL, car_lot_id INT DEFAULT NULL, INDEX IDX_6FA162BDA76ED395 (user_id), INDEX IDX_6FA162BDB0A34905 (car_lot_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE saved_car_search ADD CONSTRAINT FK_6FA162BDA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE saved_car_search ADD CONSTRAINT FK_6FA162BDB0A34905 FOREIGN KEY (car_lot_id) REFERENCES car_lot (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE saved_car_search DROP FOREIGN KEY FK_6FA162BDA76ED395');
        $this->addSql('ALTER TABLE saved_car_search DROP FOREIGN KEY FK_6FA162BDB0A34905');
        $this->addSql('DROP TABLE saved_car_search');
    }
}
