<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * US-008: accounts and access journal (module Accès). Passwords are stored hashed only.
 */
final class Version20261224020001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utilisateurs et journal des accès';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE utilisateurs (id VARCHAR(8) PRIMARY KEY, email VARCHAR(180) NOT NULL UNIQUE, nom VARCHAR(120) NOT NULL, role VARCHAR(20) NOT NULL CHECK (role IN (\'chef_de_projet\', \'directeur\')), collaborateur_id VARCHAR(8) DEFAULT NULL, mot_de_passe VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE TABLE journal_acces (id SERIAL PRIMARY KEY, survenu_le TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, evenement VARCHAR(30) NOT NULL, utilisateur_id VARCHAR(8) DEFAULT NULL, identifiant_empreinte VARCHAR(16) DEFAULT NULL, detail VARCHAR(200) DEFAULT NULL)');
        $this->addSql('CREATE INDEX idx_journal_acces_survenu_le ON journal_acces (survenu_le)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE journal_acces');
        $this->addSql('DROP TABLE utilisateurs');
    }
}
