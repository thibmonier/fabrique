<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * US-013: the staffing reads the planned assignments of a window of weeks and tells firm from
 * provisional (docs/03, section Index). The tables already exist; only the read index is new.
 */
final class Version20261226130001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index de lecture sur affectations (semaine_du, statut)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_affectations_semaine_statut ON affectations (semaine_du, statut)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_affectations_semaine_statut');
    }
}
