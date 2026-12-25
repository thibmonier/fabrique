<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * US-007: history of the calculated project status (docs/03, "Historique des statuts").
 */
final class Version20261225100001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Historique des statuts de projet';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE historique_statuts (
            id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            projet_id VARCHAR(8) NOT NULL,
            calcule_le DATE NOT NULL,
            ancien_statut VARCHAR(10) DEFAULT NULL,
            nouveau_statut VARCHAR(10) NOT NULL,
            critere_declencheur VARCHAR(40) DEFAULT NULL,
            motifs JSONB NOT NULL
        )');
        // Both reads are "the rows of one project in date order": the latest status before each
        // write, and the history. The id closes the key so that two changes of one day keep their order.
        $this->addSql('CREATE INDEX idx_historique_statuts_projet_date ON historique_statuts (projet_id, calcule_le, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE historique_statuts');
    }
}
