<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * US-004: an anomaly of an import carries its type (docs/03, "Anomalies d'un import"), not only
 * "rejection" or "absence". Existing rows are classified from the wording they were written with.
 */
final class Version20261226000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Type d\'anomalie sur les constats d\'import';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import_findings RENAME COLUMN kind TO type');
        $this->addSql('ALTER TABLE import_findings ALTER COLUMN type TYPE VARCHAR(30)');
        $this->addSql("UPDATE import_findings SET type = 'ligne_absente' WHERE type = 'absence'");
        $this->addSql("UPDATE import_findings SET type = CASE
            WHEN reason LIKE 'Doublon exact%' THEN 'doublon_exact'
            WHEN reason LIKE 'Clé «%' THEN 'cle_en_conflit'
            WHEN reason LIKE '% inconnu : %' THEN 'identifiant_inconnu'
            ELSE 'ligne_invalide' END
            WHERE type = 'rejection'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE import_findings SET type = CASE WHEN type = 'ligne_absente' THEN 'absence' ELSE 'rejection' END");
        $this->addSql("DELETE FROM import_findings WHERE type NOT IN ('absence', 'rejection')");
        $this->addSql('ALTER TABLE import_findings ALTER COLUMN type TYPE VARCHAR(20)');
        $this->addSql('ALTER TABLE import_findings RENAME COLUMN type TO kind');
    }
}
