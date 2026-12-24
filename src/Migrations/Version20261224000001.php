<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * US-001: first schema, one table per file of the fictional dataset (docs/03-donnees.md).
 */
final class Version20261224000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial du jeu fictif';
    }

    public function up(Schema $schema): void
    {
        foreach (self::TABLES as $table => $definition) {
            $this->addSql(sprintf('CREATE TABLE %s (%s)', $table, $definition));
        }
    }

    public function down(Schema $schema): void
    {
        foreach (array_keys(self::TABLES) as $table) {
            $this->addSql(sprintf('DROP TABLE %s', $table));
        }
    }

    private const TABLES = [
        'collaborateurs' => 'id VARCHAR(8) PRIMARY KEY, nom VARCHAR(120) NOT NULL, profil VARCHAR(60) NOT NULL, site VARCHAR(60) NOT NULL, facturable BOOLEAN NOT NULL, jours_par_semaine NUMERIC(5,2) NOT NULL',
        'couts_profils' => 'profil VARCHAR(60) NOT NULL, cout_journalier NUMERIC(10,2) NOT NULL, valable_a_partir_du DATE NOT NULL, PRIMARY KEY (profil, valable_a_partir_du)',
        'projets' => 'id VARCHAR(8) PRIMARY KEY, nom VARCHAR(160) NOT NULL, client VARCHAR(160) NOT NULL, type VARCHAR(30) NOT NULL, chef_de_projet_id VARCHAR(8) NOT NULL, jours_vendus NUMERIC(8,2) NOT NULL, montant_contrat NUMERIC(12,2) NOT NULL, statut VARCHAR(30) NOT NULL, prochain_jalon VARCHAR(160) NOT NULL, date_jalon DATE NOT NULL',
        'temps' => 'id VARCHAR(16) PRIMARY KEY, collaborateur_id VARCHAR(8) NOT NULL, projet_id VARCHAR(8) NOT NULL, semaine_du DATE NOT NULL, jours NUMERIC(6,2) NOT NULL, valide BOOLEAN NOT NULL',
        'reste_a_faire' => 'projet_id VARCHAR(8) NOT NULL, lot VARCHAR(120) NOT NULL, date_saisie DATE NOT NULL, jours NUMERIC(8,2) NOT NULL, auteur_id VARCHAR(8) NOT NULL, PRIMARY KEY (projet_id, lot, date_saisie)',
        'affectations' => 'collaborateur_id VARCHAR(8) NOT NULL, projet_id VARCHAR(8) NOT NULL, semaine_du DATE NOT NULL, jours NUMERIC(6,2) NOT NULL, statut VARCHAR(30) NOT NULL, PRIMARY KEY (collaborateur_id, projet_id, semaine_du, statut)',
        'besoins' => 'projet_id VARCHAR(8) NOT NULL, semaine_du DATE NOT NULL, profil VARCHAR(60) NOT NULL, jours NUMERIC(8,2) NOT NULL, PRIMARY KEY (projet_id, semaine_du, profil)',
        'absences' => 'collaborateur_id VARCHAR(8) NOT NULL, semaine_du DATE NOT NULL, jours NUMERIC(6,2) NOT NULL, PRIMARY KEY (collaborateur_id, semaine_du)',
        'echeances' => 'projet_id VARCHAR(8) NOT NULL, libelle VARCHAR(160) NOT NULL, date_prevue DATE NOT NULL, montant NUMERIC(12,2) NOT NULL, etat VARCHAR(30) NOT NULL, PRIMARY KEY (projet_id, libelle, date_prevue)',
        'points_hebdomadaires' => 'projet_id VARCHAR(8) NOT NULL, semaine VARCHAR(10) NOT NULL, etat VARCHAR(30) NOT NULL, delais VARCHAR(10) NOT NULL, perimetre_qualite VARCHAR(10) NOT NULL, budget VARCHAR(10) NOT NULL, relation_client VARCHAR(10) NOT NULL, confiance_jalon SMALLINT NOT NULL, PRIMARY KEY (projet_id, semaine)',
        'arbitrages' => 'projet_id VARCHAR(8) NOT NULL, demande_le DATE NOT NULL, demandeur_id VARCHAR(8) NOT NULL, type VARCHAR(30) NOT NULL, cause TEXT NOT NULL, options TEXT NOT NULL, echeance DATE NOT NULL, etat VARCHAR(30) NOT NULL, PRIMARY KEY (projet_id, demande_le, type)',
        'notes' => 'id SERIAL PRIMARY KEY, projet_id VARCHAR(8) NOT NULL, date DATE NOT NULL, auteur VARCHAR(120) NOT NULL, type VARCHAR(30) NOT NULL, texte TEXT NOT NULL',
        'ca_mensuel' => 'mois VARCHAR(7) PRIMARY KEY, ca_produit NUMERIC(12,2) NOT NULL',
    ];
}
