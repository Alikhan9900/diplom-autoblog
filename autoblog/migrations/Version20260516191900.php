<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260516191900 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE car_owner_history (id INT AUTO_INCREMENT NOT NULL, owner_name VARCHAR(255) NOT NULL, owner_phone VARCHAR(50) DEFAULT NULL, start_date DATETIME DEFAULT NULL, end_date DATETIME DEFAULT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, car_id INT NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_5444561C3C6F69F (car_id), INDEX IDX_5444561B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE car_price_history (id INT AUTO_INCREMENT NOT NULL, old_price DOUBLE PRECISION NOT NULL, new_price DOUBLE PRECISION NOT NULL, currency VARCHAR(10) NOT NULL, changed_at DATETIME NOT NULL, car_id INT NOT NULL, changed_by_id INT DEFAULT NULL, INDEX IDX_E2140BE2C3C6F69F (car_id), INDEX IDX_E2140BE2828AD0A0 (changed_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE car_status_history (id INT AUTO_INCREMENT NOT NULL, old_status VARCHAR(50) NOT NULL, new_status VARCHAR(50) NOT NULL, comment LONGTEXT DEFAULT NULL, changed_at DATETIME NOT NULL, car_id INT NOT NULL, changed_by_id INT DEFAULT NULL, INDEX IDX_E21389EEC3C6F69F (car_id), INDEX IDX_E21389EE828AD0A0 (changed_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE car_owner_history ADD CONSTRAINT FK_5444561C3C6F69F FOREIGN KEY (car_id) REFERENCES car (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE car_owner_history ADD CONSTRAINT FK_5444561B03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE car_price_history ADD CONSTRAINT FK_E2140BE2C3C6F69F FOREIGN KEY (car_id) REFERENCES car (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE car_price_history ADD CONSTRAINT FK_E2140BE2828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE car_status_history ADD CONSTRAINT FK_E21389EEC3C6F69F FOREIGN KEY (car_id) REFERENCES car (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE car_status_history ADD CONSTRAINT FK_E21389EE828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE car_owner_history DROP FOREIGN KEY FK_5444561C3C6F69F');
        $this->addSql('ALTER TABLE car_owner_history DROP FOREIGN KEY FK_5444561B03A8386');
        $this->addSql('ALTER TABLE car_price_history DROP FOREIGN KEY FK_E2140BE2C3C6F69F');
        $this->addSql('ALTER TABLE car_price_history DROP FOREIGN KEY FK_E2140BE2828AD0A0');
        $this->addSql('ALTER TABLE car_status_history DROP FOREIGN KEY FK_E21389EEC3C6F69F');
        $this->addSql('ALTER TABLE car_status_history DROP FOREIGN KEY FK_E21389EE828AD0A0');
        $this->addSql('DROP TABLE car_owner_history');
        $this->addSql('DROP TABLE car_price_history');
        $this->addSql('DROP TABLE car_status_history');
    }
}
