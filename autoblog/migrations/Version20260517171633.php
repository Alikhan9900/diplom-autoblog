<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260517171633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE delivery_stage_history (id INT AUTO_INCREMENT NOT NULL, stage VARCHAR(50) NOT NULL, status VARCHAR(50) NOT NULL, description LONGTEXT DEFAULT NULL, completed_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, tracking_id INT NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_AAB177E67D05ABBE (tracking_id), INDEX IDX_AAB177E6B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE delivery_tracking (id INT AUTO_INCREMENT NOT NULL, current_stage VARCHAR(50) NOT NULL, estimated_delivery_date DATETIME DEFAULT NULL, note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, car_order_id INT NOT NULL, UNIQUE INDEX UNIQ_C91D83702A9583C (car_order_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE delivery_stage_history ADD CONSTRAINT FK_AAB177E67D05ABBE FOREIGN KEY (tracking_id) REFERENCES delivery_tracking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE delivery_stage_history ADD CONSTRAINT FK_AAB177E6B03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE delivery_tracking ADD CONSTRAINT FK_C91D83702A9583C FOREIGN KEY (car_order_id) REFERENCES car_order (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE delivery_stage_history DROP FOREIGN KEY FK_AAB177E67D05ABBE');
        $this->addSql('ALTER TABLE delivery_stage_history DROP FOREIGN KEY FK_AAB177E6B03A8386');
        $this->addSql('ALTER TABLE delivery_tracking DROP FOREIGN KEY FK_C91D83702A9583C');
        $this->addSql('DROP TABLE delivery_stage_history');
        $this->addSql('DROP TABLE delivery_tracking');
    }
}
