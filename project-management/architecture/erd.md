# Modèle de données

Dérivé de `docs/03-donnees.md`. Les noms d'objets sont ceux de la
spécification ; les noms de tables et de colonnes seront en anglais, selon la
règle de langue du projet.

## Diagramme

```mermaid
erDiagram
    CLIENT ||--o{ PROJET : "porte"
    PROJET ||--o{ LOT : "découpé en"
    PROJET ||--o{ JALON : "jalonné par"
    PROJET ||--o{ ECHEANCE : "facturé par"
    LOT ||--o{ RESTE_A_FAIRE : "estimé par"
    COLLABORATEUR }o--|| PROFIL : "a pour"
    PROFIL ||--o{ COUT_JOURNALIER : "coûte"
    COLLABORATEUR ||--o{ TEMPS : "déclare"
    PROJET ||--o{ TEMPS : "consomme"
    COLLABORATEUR ||--o{ AFFECTATION : "affecté par"
    PROJET ||--o{ AFFECTATION : "staffé par"
    COLLABORATEUR ||--o{ ABSENCE : "absent"
    PROJET ||--o{ BESOIN : "exprime"
    PROJET ||--o{ POINT_HEBDOMADAIRE : "suivi par"
    POINT_HEBDOMADAIRE ||--o{ COTATION : "cote"
    PROJET ||--o{ NOTE : "annoté par"
    PROJET ||--o{ ARBITRAGE : "bloqué par"
    ARBITRAGE |o--o| REPONSE : "résolu par"
    PROJET ||--o{ STATUT_CALCULE : "historisé par"
    SEUIL ||--o{ STATUT_CALCULE : "déclenche"
    PROJET ||--o{ ALERTE : "signalé par"
    SOURCE ||--o{ IMPORT : "alimente"
    IMPORT ||--o{ ANOMALIE : "rejette"
    IMPORT ||--o{ CORRESPONDANCE : "relie"
    UTILISATEUR }o--|| ROLE : "a pour"
    UTILISATEUR ||--o{ JOURNAL : "trace"
    UTILISATEUR |o--o| COLLABORATEUR : "correspond à"

    PROJET {
        string id PK
        string nom
        string client_id FK
        string type
        string chef_de_projet_id FK
        int jours_vendus
        decimal montant_contrat
        string statut_saisi
        string prochain_jalon
        date date_jalon
    }
    RESTE_A_FAIRE {
        string projet_id FK
        string lot
        date date_saisie
        decimal jours
        string auteur_id FK
    }
    TEMPS {
        string id PK
        string collaborateur_id FK
        string projet_id FK
        date semaine_du
        decimal jours
    }
    AFFECTATION {
        string collaborateur_id FK
        string projet_id FK
        date semaine_du
        string statut
        decimal jours
    }
    STATUT_CALCULE {
        string projet_id FK
        datetime calcule_le
        string statut
        string critere_declencheur
        decimal valeur
        decimal seuil
    }
    SEUIL {
        string critere PK
        decimal valeur_orange
        decimal valeur_rouge
        date valable_a_partir_du
    }
```

## Ce que le modèle ne stocke pas

Conformément à ADR-03, **aucun indicateur calculé n'est stocké** : atterrissage,
dérive, avancement, CA produit, coût, marges, carnet, intercontrat et besoins
non couverts sont recalculés à la lecture. Les y stocker ouvrirait la porte à la
divergence entre écrans (R-04), que FR-014 interdit.

Seule exception, et elle est exigée : `STATUT_CALCULE`, historisé **à chaque
changement** avec le critère déclencheur, sa valeur et le seuil franchi. Sans cet
historique, « depuis quand ce projet est-il rouge ? » n'a pas de réponse
(`docs/03`).

## Clés d'unicité, reprises des fichiers d'import

Ces clés ne sont pas un détail d'import : ce sont les contraintes d'unicité de
la base, et ce qui rend la rejouabilité (FR-025) vérifiable.

| Objet | Clé d'unicité |
| --- | --- |
| Collaborateur, projet | `id` |
| Coût journalier | `profil`, `valable_a_partir_du` |
| Temps | `id` |
| Reste à faire | `projet_id`, `lot`, `date_saisie` |
| Affectation | `collaborateur_id`, `projet_id`, `semaine_du`, `statut` |
| Besoin | `projet_id`, `semaine_du`, `profil` |
| Absence | `collaborateur_id`, `semaine_du` |
| Échéance | `projet_id`, `libelle`, `date_prevue` |
| Point hebdomadaire | `projet_id`, `semaine` |
| Arbitrage | `projet_id`, `demande_le`, `type` |
| CA mensuel | `mois` |
| Note | **Aucune** — import initial seulement |

## Index attendus

Les requêtes du prototype sont dominées par trois axes : le projet, la semaine
et le collaborateur. Les index suivants en découlent, à confirmer par la mesure
de performance d'ADR-03 plutôt qu'à poser d'avance.

| Table | Index | Requête servie |
| --- | --- | --- |
| `temps` | `(projet_id, semaine_du)` | Consommé par projet, atterrissage |
| `temps` | `(collaborateur_id, semaine_du)` | Classement d'une personne pour une semaine |
| `affectation` | `(semaine_du, statut)` | Activité à 4 et 8 semaines, intercontrat |
| `besoin` | `(projet_id, semaine_du, profil)` | Besoins non couverts |
| `reste_a_faire` | `(projet_id, lot, date_saisie DESC)` | Dernière saisie par lot, ancienneté |
| `statut_calcule` | `(projet_id, calcule_le DESC)` | Statut courant, « depuis quand » |
| `echeance` | `(projet_id, date_prevue)` | Retards de facturation |
| `projet` | `(chef_de_projet_id)` | Filtrage des droits du chef de projet |

## Conventions de format

Reprises de `docs/03` : dates `AAAA-MM-JJ`, décimales avec un point, une semaine
désignée par **la date de son lundi**. Cette dernière convention est structurante :
toutes les tables hebdomadaires portent `semaine_du`, jamais un numéro de semaine.

## Données nominatives

`COLLABORATEUR`, `TEMPS`, `ABSENCE` et `AFFECTATION` portent des données
nominatives. Trois règles s'y appliquent et descendent jusqu'au modèle :

1. Aucun motif d'absence n'est stocké ni affiché (NFR-007). `ABSENCE` porte des jours, pas une cause.
2. Un total qui permettrait de déduire le coût d'une seule personne est masqué (NFR-006).
3. Avant tout envoi au modèle d'IA, les noms sont remplacés par des codes, notes comprises (FR-038).
