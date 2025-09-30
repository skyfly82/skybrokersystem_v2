<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for courier system entities
 * Creates tables for courier configurations, rates, and pickup points
 */
final class Version20250929CourierEntities extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create courier system tables: configurations, rates, and pickup points';
    }

    public function up(Schema $schema): void
    {
        // v2_courier_configurations table
        $this->addSql('CREATE TABLE v2_courier_configurations (
            id INT AUTO_INCREMENT NOT NULL,
            courier_code VARCHAR(50) NOT NULL,
            environment VARCHAR(20) NOT NULL DEFAULT "sandbox",
            api_credentials JSON NOT NULL,
            settings JSON DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_sandbox TINYINT(1) NOT NULL DEFAULT 1,
            timeout_seconds INT NOT NULL DEFAULT 30,
            retry_attempts INT NOT NULL DEFAULT 3,
            rate_limit_per_hour INT NOT NULL DEFAULT 100,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            last_used_at DATETIME DEFAULT NULL,
            INDEX idx_courier_code (courier_code),
            INDEX idx_is_active (is_active),
            UNIQUE KEY unique_courier_env (courier_code, environment),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // v2_courier_rates table
        $this->addSql('CREATE TABLE v2_courier_rates (
            id INT AUTO_INCREMENT NOT NULL,
            courier_code VARCHAR(50) NOT NULL,
            service_type VARCHAR(50) NOT NULL,
            from_postal_code VARCHAR(20) NOT NULL,
            to_postal_code VARCHAR(20) NOT NULL,
            weight NUMERIC(8, 3) NOT NULL,
            dimensions JSON DEFAULT NULL,
            price NUMERIC(10, 2) NOT NULL,
            currency VARCHAR(3) NOT NULL DEFAULT "PLN",
            delivery_time TEXT DEFAULT NULL,
            is_available TINYINT(1) NOT NULL DEFAULT 1,
            additional_services JSON DEFAULT NULL,
            metadata JSON DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            valid_until DATETIME NOT NULL,
            cache_key VARCHAR(100) DEFAULT NULL,
            INDEX idx_courier_code (courier_code),
            INDEX idx_from_postal (from_postal_code),
            INDEX idx_to_postal (to_postal_code),
            INDEX idx_service_type (service_type),
            INDEX idx_valid_until (valid_until),
            INDEX idx_created_at (created_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // v2_courier_pickup_points table
        $this->addSql('CREATE TABLE v2_courier_pickup_points (
            id INT AUTO_INCREMENT NOT NULL,
            courier_code VARCHAR(50) NOT NULL,
            external_id VARCHAR(100) NOT NULL,
            name VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            postal_code VARCHAR(20) NOT NULL,
            city VARCHAR(100) NOT NULL,
            country VARCHAR(100) NOT NULL DEFAULT "Poland",
            latitude NUMERIC(10, 8) DEFAULT NULL,
            longitude NUMERIC(11, 8) DEFAULT NULL,
            point_type VARCHAR(50) DEFAULT NULL,
            opening_hours JSON DEFAULT NULL,
            supported_services JSON DEFAULT NULL,
            specifications JSON DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_available TINYINT(1) NOT NULL DEFAULT 1,
            metadata JSON DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            last_sync_at DATETIME DEFAULT NULL,
            INDEX idx_courier_code (courier_code),
            INDEX idx_postal_code (postal_code),
            INDEX idx_city (city),
            INDEX idx_is_active (is_active),
            INDEX idx_coordinates (latitude, longitude),
            UNIQUE KEY unique_courier_external_id (courier_code, external_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS v2_courier_pickup_points');
        $this->addSql('DROP TABLE IF EXISTS v2_courier_rates');
        $this->addSql('DROP TABLE IF EXISTS v2_courier_configurations');
    }
}