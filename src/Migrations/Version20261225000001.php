<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Index on temps, the first known breaking point of the read-time architecture of
 * ADR-03 (docs/03, section Index). Every read of the table filters on projet_id.
 */
final class Version20261225000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index de lecture sur temps (projet_id, semaine_du)';
    }

    public function up(Schema $schema): void
    {
        // Composite rather than projet_id alone: the project sheet also bounds the weeks,
        // and the cost per profile filters on the project only, which the leading column serves.
        $this->addSql('CREATE INDEX idx_temps_projet_semaine ON temps (projet_id, semaine_du)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_temps_projet_semaine');
    }
}
