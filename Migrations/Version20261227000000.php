<?php

/*
 * This file is part of the "Contracts" plugin for Kimai.
 * Copyright (c) 2026, Michael Ranner (azedo.at)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ContractsBundle\Migrations;

use App\Doctrine\AbstractMigration;
use Doctrine\DBAL\Schema\Schema;

final class Version20261227000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the tables for contracts and licenses';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE kimai2_contracts_licenses (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(150) NOT NULL,
            vendor VARCHAR(150) DEFAULT NULL,
            purchase_price NUMERIC(10, 2) DEFAULT NULL,
            currency VARCHAR(3) NOT NULL,
            term_months INT DEFAULT NULL,
            renewal_date DATE DEFAULT NULL,
            cancelled_date DATE DEFAULT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE kimai2_contracts (
            id INT AUTO_INCREMENT NOT NULL,
            customer_id INT DEFAULT NULL,
            customer_name VARCHAR(150) DEFAULT NULL,
            name VARCHAR(150) NOT NULL,
            comment LONGTEXT DEFAULT NULL,
            start DATE DEFAULT NULL,
            end DATE DEFAULT NULL,
            visible TINYINT(1) DEFAULT 1 NOT NULL,
            price NUMERIC(10, 2) DEFAULT NULL,
            term_months INT DEFAULT NULL,
            last_invoice_date DATE DEFAULT NULL,
            invoice_by_email TINYINT(1) DEFAULT 0 NOT NULL,
            license_id INT DEFAULT NULL,
            created_at DATETIME DEFAULT NULL,
            external_id VARCHAR(64) DEFAULT NULL,
            INDEX IDX_CONTRACTS_CUSTOMER (customer_id),
            INDEX IDX_CONTRACTS_LICENSE (license_id),
            INDEX IDX_CONTRACTS_VISIBLE (visible),
            INDEX IDX_CONTRACTS_LAST_INVOICE (last_invoice_date),
            UNIQUE INDEX UNIQ_CONTRACTS_EXTERNAL_ID (external_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE kimai2_contracts ADD CONSTRAINT FK_319487169395C3F3 FOREIGN KEY (customer_id) REFERENCES kimai2_customers (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE kimai2_contracts ADD CONSTRAINT FK_31948716460F904B FOREIGN KEY (license_id) REFERENCES kimai2_contracts_licenses (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('kimai2_contracts');
        $schema->dropTable('kimai2_contracts_licenses');
    }
}
