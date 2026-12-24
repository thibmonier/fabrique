# C4 niveau 3 — Composants (modules)

```mermaid
graph TB
    subgraph ecrans["Interface et API"]
        UI["Écrans Twig<br/>Stimulus, Live Components"]
        API["API Platform 5<br/>Contrat OpenAPI"]
    end

    ACCES["<b>Accès</b><br/>Utilisateur, rôle, journal<br/>Droits vérifiés côté serveur"]
    PILOTAGE["<b>Pilotage</b><br/>Seuil, statut calculé, alerte<br/>PHP pur, sans base ni framework"]

    PROJET["<b>Projet</b><br/>Client, projet, lot, jalon,<br/>échéance, reste à faire"]
    TEMPS["<b>Temps</b><br/>Collaborateur, profil, temps,<br/>affectation, besoin, absence"]
    SUIVI["<b>Suivi</b><br/>Point hebdomadaire, cotation,<br/>note, arbitrage, réponse"]
    FINANCE["<b>Finance</b><br/>Coût journalier par profil,<br/>CA mensuel"]

    INTEGRATION["<b>Intégration</b><br/>Source, import,<br/>correspondance, anomalie"]
    ASSISTANCE["<b>Assistance</b><br/>Point d'accès unique au modèle<br/>Anonymisation, journal, plafond"]

    UI --> ACCES
    API --> ACCES
    UI --> PILOTAGE
    API --> PILOTAGE
    UI --> SUIVI
    API --> SUIVI

    PILOTAGE -->|"lecture seule"| PROJET
    PILOTAGE -->|"lecture seule"| TEMPS
    PILOTAGE -->|"lecture seule"| SUIVI
    PILOTAGE -->|"lecture seule"| FINANCE

    TEMPS -.->|"par identifiant"| PROJET
    SUIVI -.->|"par identifiant"| PROJET

    INTEGRATION -->|"interfaces d'écriture"| PROJET
    INTEGRATION -->|"interfaces d'écriture"| TEMPS
    INTEGRATION -->|"interfaces d'écriture"| SUIVI
    INTEGRATION -->|"interfaces d'écriture"| FINANCE

    ASSISTANCE -->|"lecture seule"| PILOTAGE
    ASSISTANCE -->|"lecture seule"| SUIVI

    classDef calc fill:#238636,stroke:#1a6e2b,color:#fff
    classDef metier fill:#1f6feb,stroke:#0b4fb8,color:#fff
    classDef transverse fill:#9e6a03,stroke:#7a5200,color:#fff
    class PILOTAGE calc
    class PROJET,TEMPS,SUIVI,FINANCE metier
    class INTEGRATION,ASSISTANCE,ACCES transverse
```

## Règles de dépendance

Reprises de `docs/05-architecture.md`, et vérifiées automatiquement (NFR-022) :

1. **Un module n'écrit jamais dans les tables d'un autre.** Les dépendances entre modules métier se font par identifiant, jamais par jointure directe.
2. **Pilotage ne fait que lire, et ne dépend que de Partagé.** Il n'écrit nulle part, sauf l'historique des statuts qui lui appartient. Les flèches « lecture seule » du diagramme sont des flux de données, **pas des dépendances de code** : Pilotage reçoit des structures simples, jamais les entités des autres modules. Sans cela, la persistance de Projet, Temps et Suivi entrerait dans le code de calcul et la règle « PHP pur » ne tiendrait plus. Le contrôle des dépendances déclare donc `Pilotage: [Shared]`.
3. **Intégration écrit par les interfaces d'écriture** que les modules métier exposent, jamais dans leurs tables.
4. **Assistance lit Pilotage et Suivi**, et rien d'autre. Elle n'écrit aucun chiffre (FR-036).
5. **Pas d'abstraction « au cas où »** (CT-06) : une interface existe si deux implémentations existent ou si un test l'exige.

## Le module Pilotage

C'est le cœur, et il est volontairement pauvre en technique :

- **PHP pur**, sans base de données ni framework, exécutable en quelques millisecondes (CT-03).
- **Une règle de calcul à un seul endroit** : écrans, API et exports l'appellent, aucun ne la réimplémente (NFR-010). C'est ce qui garantit FR-014, « un chiffre affiché à deux endroits est identique ».
- **Les seuils sont des paramètres**, pas des constantes (NFR-011).
- **Les tests sont écrits avant le code**, contre `data/resultats_attendus.json` (NFR-012), et couvrent les cas limites de `docs/02` (NFR-013).

## Vérification des droits

Les droits sont vérifiés dans le module Accès, côté serveur, à l'identique pour
l'écran, l'API, les exports et les totaux (NFR-004). Les écrans et l'API passent
par le même point : c'est ce qui rend testable FR-028, « tests de droits
exécutés sur les deux accès », et ce qui évite R-12.

Deux règles de filtrage descendent jusque dans les agrégats :

- Un chef de projet ne voit que ses projets, y compris dans les totaux.
- Un total qui permettrait de déduire le coût d'une seule personne est masqué (NFR-006).
