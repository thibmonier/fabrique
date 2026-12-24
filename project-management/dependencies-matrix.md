# Matrice des dépendances

## Entre epics

```mermaid
graph TD
    E1["EPIC-001<br/>Socle et calculs<br/>52 pts"]
    E2["EPIC-002<br/>Projets<br/>49 pts"]
    E3["EPIC-003<br/>Saisie<br/>26 pts"]
    E4["EPIC-004<br/>Accueils<br/>32 pts"]
    E5["EPIC-005<br/>Assistance et démonstration<br/>26 pts"]

    E1 --> E2
    E1 --> E3
    E1 --> E4
    E1 --> E5
    E2 --> E3
    E2 --> E4
    E3 --> E4
    E3 --> E5

    style E1 fill:#FCEBE9,stroke:#B3261E
    style E4 fill:#FDF0D5,stroke:#855300
```

EPIC-001 est le prérequis de tous les autres : il porte les calculs, les imports
et les droits. EPIC-004 est le plus contraint, car il agrège le travail des trois
epics précédents.

| Epic | Prérequis | Dépendants |
| --- | --- | --- |
| EPIC-001 Socle et calculs | Aucun | EPIC-002, EPIC-003, EPIC-004, EPIC-005 |
| EPIC-002 Projets | EPIC-001 | EPIC-003, EPIC-004 |
| EPIC-003 Saisie | EPIC-001, EPIC-002 | EPIC-004, EPIC-005 |
| EPIC-004 Accueils | EPIC-001, EPIC-002, EPIC-003 | Aucun |
| EPIC-005 Assistance et démonstration | EPIC-001, EPIC-003 | Aucun |

## Chemin critique

```mermaid
graph LR
    A["US-001<br/>Socle<br/>5"] --> B["US-003<br/>Import<br/>8"]
    B --> C["US-005<br/>Calculs<br/>5"]
    C --> D["US-007<br/>Statut<br/>8"]
    D --> E["US-023<br/>Accueil CP<br/>8"]
    E --> F["US-028<br/>Cohérence<br/>3"]

    style A fill:#FCEBE9,stroke:#B3261E
    style C fill:#FCEBE9,stroke:#B3261E
    style F fill:#FCEBE9,stroke:#B3261E
```

**Chemin critique : US-001 → US-003 → US-005 → US-007 → US-023 → US-028, soit 37 points.**

Il va du socle à la cohérence des chiffres en passant par le statut d'un projet.
Ce n'est pas un hasard : c'est exactement la chaîne qui porte la promesse du
produit — importer, calculer, qualifier, alerter, et garantir que le chiffre est
le même partout.

Tout retard sur US-005 ou US-007 décale PT-05, donc la décision de fin de
prototype.

## Dépendances entre stories

| Story | Bloquée par | Bloque |
| --- | --- | --- |
| US-001 Socle technique | — | US-002, US-003, US-005, US-008, US-033, US-034 |
| US-002 Veille des versions | US-001 | — |
| US-003 Import CSV | US-001 | US-004, US-005, US-013 |
| US-004 Correspondances | US-003 | — |
| US-005 Calculs du projet | US-001, US-003 | US-006, US-007, US-010 |
| US-006 Marges | US-005 | US-014 |
| US-007 Statut | US-005 | US-009, US-012, US-023, US-025 |
| US-008 Droits | US-001 | US-009, US-010, US-027, US-034 |
| US-009 Liste des projets | US-007, US-008 | US-014 |
| US-010 Fiche projet | US-005, US-008 | US-011, US-021 |
| US-011 Reste à faire | US-010 | US-018 |
| US-012 Échéancier | US-007 | — |
| US-013 Staffing | US-003 | US-026 |
| US-014 Dashboard Projets | US-006, US-009 | US-015, US-028 |
| US-015 Filtres | US-014 | — |
| US-016 Thèmes | US-008 | US-017 |
| US-017 Graphiques en clair | US-016 | — |
| US-018 Point hebdomadaire | US-011 | US-019, US-020, US-030 |
| US-019 Cotation | US-018 | — |
| US-020 Confiance | US-018 | — |
| US-021 Notes | US-010 | US-029 |
| US-022 Arbitrage | US-010 | US-025 |
| US-023 Accueil chef de projet | US-007 | US-024, US-028 |
| US-024 Page sans alerte | US-023 | — |
| US-025 Accueil directeur | US-007, US-022 | US-027, US-028 |
| US-026 Activité à 4 semaines | US-013 | US-028 |
| US-027 Chiffres clés | US-008, US-025 | US-028 |
| US-028 Cohérence | US-014, US-023, US-025, US-026, US-027 | — |
| US-029 Point d'accès au modèle | US-021 | US-030, US-031, US-032 |
| US-030 Synthèse validée | US-018, US-029 | — |
| US-031 Coût et interrupteur | US-029 | — |
| US-032 Aucun chiffre du modèle | US-029 | — |
| US-033 Déploiement | US-001 | — |
| US-034 Parité écran / API | US-001, US-008 | — |

## Point d'attention sur INVEST

Le critère **I (Independent)** de la porte backlog considère qu'une story avec
`blocked_by` non vide n'est pas indépendante. 29 des 34 stories ont une
dépendance, parce que ce produit est une chaîne : on ne peut pas afficher un
atterrissage avant de savoir le calculer, ni le calculer avant d'avoir importé
les temps.

Ces dépendances sont **réelles et ordonnancées**, pas des couplages accidentels :
aucune n'est circulaire, et chaque story reste livrable seule une fois ses
prérequis faits. Les découper pour satisfaire un compteur produirait des stories
plus petites mais non livrables, ce qui contredirait le V et le N d'INVEST.
