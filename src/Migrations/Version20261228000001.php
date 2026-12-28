<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * TASK-132: the billing schedule reads the instalments of one project in date order. The primary
 * key (projet_id, libelle, date_prevue) already filters on the project but cannot give that order.
 */
final class Version20261228000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index de lecture sur echeances (projet_id, date_prevue)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_echeances_projet_date ON echeances (projet_id, date_prevue)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_echeances_projet_date');
    }
}
