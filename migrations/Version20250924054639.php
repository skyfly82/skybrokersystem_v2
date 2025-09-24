<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250924054639 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE customer_audit_log (id INT AUTO_INCREMENT NOT NULL, customer_id INT NOT NULL, event_type VARCHAR(50) NOT NULL, event_description VARCHAR(255) NOT NULL, event_data JSON DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, created_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, old_data JSON DEFAULT NULL, new_data JSON DEFAULT NULL, INDEX idx_customer_audit_customer (customer_id), INDEX idx_customer_audit_event_type (event_type), INDEX idx_customer_audit_created_at (created_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE customer_audit_log ADD CONSTRAINT FK_5D1C38EF9395C3F3 FOREIGN KEY (customer_id) REFERENCES v2_customers (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE customer_audit_log DROP FOREIGN KEY FK_5D1C38EF9395C3F3');
        $this->addSql('DROP TABLE customer_audit_log');
    }
}
