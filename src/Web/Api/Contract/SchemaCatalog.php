<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

/** The JSON schemas the generator cannot infer from `array` properties. They describe IndicatorsPayload and StatusPayload. */
final class SchemaCatalog
{
    /** @return array<string, array<string, mixed>> */
    public static function components(): array
    {
        return [
            'Probleme' => ['type' => 'object', 'description' => 'Erreur au format RFC 9457 (`application/problem+json`). `type` est un identifiant stable ; `title` et `detail` sont en français ; aucune trace d\'exécution.', 'required' => ['type', 'title', 'status'], 'properties' => [
                'type' => ['type' => 'string', 'example' => '/erreurs/introuvable'],
                'title' => ['type' => 'string'],
                'status' => ['type' => 'integer'],
                'detail' => ['type' => 'string'],
                'violations' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['propertyPath' => ['type' => 'string'], 'message' => ['type' => 'string'], 'code' => ['type' => ['string', 'null']]]]],
                'retry_after' => ['type' => 'integer', 'description' => 'Secondes à attendre avant de réessayer (429).'],
            ]],
            'Chiffre' => ['type' => 'object', 'description' => 'Un indicateur. Non calculable : `calculable` vaut false, `valeur` null et `motif` dit ce qui manque.', 'required' => ['calculable', 'valeur', 'unite'], 'properties' => [
                'calculable' => ['type' => 'boolean'],
                'valeur' => ['type' => ['number', 'null']],
                'unite' => ['type' => 'string', 'enum' => ['jours', 'pourcent', 'euros']],
                'motif' => ['type' => ['string', 'null']],
            ]],
            'Motif' => ['type' => 'object', 'description' => 'Un critère du statut, avec sa valeur, son seuil et la phrase affichée à l\'écran.', 'properties' => [
                'critere' => ['type' => 'string', 'example' => 'derive'],
                'libelle' => ['type' => 'string'],
                'statut' => ['type' => ['string', 'null'], 'enum' => ['rouge', 'orange', 'vert', null]],
                'valeur' => ['type' => ['number', 'null']],
                'seuil' => ['type' => ['number', 'null']],
                'unite' => ['type' => 'string'],
                'texte' => ['type' => 'string'],
            ]],
            'StatutCalcule' => ['type' => 'object', 'description' => 'Statut du projet, calculé à la lecture à partir des six critères de docs/02. `motifs` : critères qui pèsent ; `relances` : données à actualiser ; `non_evaluables` : critères sans donnée.', 'properties' => [
                'statut' => ['type' => 'string', 'enum' => ['rouge', 'orange', 'vert']],
                'libelle' => ['type' => 'string', 'example' => 'Critique'],
                'depuis' => ['type' => 'string', 'format' => 'date', 'description' => 'Jour du premier calcul donnant ce statut.'],
                'critere_declencheur' => ['type' => ['string', 'null']],
                'motifs' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Motif']],
                'relances' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Motif']],
                'non_evaluables' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Motif']],
            ]],
            'Indicateurs' => ['type' => 'object', 'description' => 'Chiffres calculés à la lecture. Sur `GET /api/projets`, seul `statut_calcule` est présent.', 'properties' => [
                'consomme' => ['type' => 'number'],
                'reste_a_faire' => ['type' => ['number', 'null']],
                'atterrissage' => ['$ref' => '#/components/schemas/Chiffre'],
                'derive' => ['$ref' => '#/components/schemas/Chiffre'],
                'avancement' => ['$ref' => '#/components/schemas/Chiffre'],
                'ca_produit' => ['$ref' => '#/components/schemas/Chiffre'],
                'marge_vendue' => ['$ref' => '#/components/schemas/Chiffre'],
                'marge_terminaison' => ['$ref' => '#/components/schemas/Chiffre'],
                'marge_perdue' => ['$ref' => '#/components/schemas/Chiffre'],
                'facture' => ['type' => 'number'],
                'statut_minimal' => ['type' => 'string'],
                'demandes' => ['type' => 'array', 'items' => ['type' => 'string']],
                'statut_calcule' => ['$ref' => '#/components/schemas/StatutCalcule'],
            ]],
        ];
    }

    /**
     * Properties to put in a schema the generator already made, where it wrote `array` and nothing more.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function properties(): array
    {
        $jalon = ['type' => 'object', 'properties' => ['libelle' => ['type' => 'string'], 'date' => ['type' => 'string', 'format' => 'date']]];

        return [
            'Projet' => ['prochain_jalon' => $jalon, 'indicateurs' => ['oneOf' => [['$ref' => '#/components/schemas/Indicateurs'], ['type' => 'null']]]],
            'Projets' => [
                'membres' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Projet']],
                'totaux' => ['type' => 'object', 'properties' => ['jours_vendus' => ['type' => 'number'], 'montant_contrat' => ['type' => 'number']]],
            ],
            'Staffing' => [
                'semaines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'semaine_du' => ['type' => 'string', 'format' => 'date', 'description' => 'Lundi de la semaine.'],
                    'ferme' => ['type' => 'number', 'description' => 'Jours affectés fermes.'],
                    'provisoire' => ['type' => 'number', 'description' => 'Jours affectés à titre provisoire.'],
                    'besoin' => ['type' => 'number'],
                    'non_couvert' => ['type' => 'number', 'description' => 'Somme par profil de (besoin − affecté), si positif ; 0 quand la semaine est couverte.'],
                    'par_profil' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['profil' => ['type' => 'string'], 'besoin' => ['type' => 'number'], 'affecte' => ['type' => 'number'], 'non_couvert' => ['type' => 'number']]]],
                ]]],
                'equipe' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'collaborateur_id' => ['type' => 'string'],
                    'nom' => ['type' => 'string'],
                    'profil' => ['type' => 'string'],
                    'semaines' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                        'semaine_du' => ['type' => 'string', 'format' => 'date'],
                        'ferme' => ['type' => 'number'],
                        'provisoire' => ['type' => 'number'],
                        'absence' => ['type' => 'number', 'description' => 'Jours d\'absence. Aucun motif n\'existe dans la réponse ni dans la base.'],
                    ]]],
                ]]],
            ],
            'CoutsProfils' => ['profils' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['profil' => ['type' => 'string'], 'cout_journalier' => ['type' => 'number'], 'valable_a_partir_du' => ['type' => 'string', 'format' => 'date']]]]],
            'Me' => ['droits' => ['type' => 'object', 'properties' => ['projets_visibles' => ['type' => 'string', 'enum' => ['tous', 'les_siens', 'aucun']], 'cout_journalier' => ['type' => 'boolean'], 'finances_entite' => ['type' => 'boolean']]]],
        ];
    }
}
