# Sprint 1 — Tâches

| | |
| --- | --- |
| Tâches | 37 |
| Heures estimées | 125 h |
| Stories | 5, soit 31 points |
| Tâches transverses | 1 |

**Aucune tâche ne dépasse 5 h** ; la règle du découpage au-delà de 8 h n'a pas eu à s'appliquer.

## Ce que la décomposition révèle

125 h d'estimation contre **9 jours ouvrés** dans la fenêtre du sprint (les
24 et 25 décembre et le 1er janvier retranchés). Rapporté à la journée, cela
suppose environ **14 h par jour ouvré**, soit deux personnes à plein temps ou
trois à 70 % de focus.

C'est le constat de la Partie 2 du Sprint Planning, et c'est précisément son
rôle : les points disent la taille relative, les heures disent la charge réelle.
À confronter à l'effectif réel avant de s'engager.

## Synthèse par story

| US | Titre | Points | Tâches | Heures |
| --- | --- | --- | --- | --- |
| US-001 | Socle technique et intégration continue | 5 | 8 | 24 h |
| US-003 | Import CSV rejouable | 8 | 8 | 30 h |
| US-005 | Calculs d'un projet | 5 | 6 | 21 h |
| US-008 | Connexion et droits des deux profils | 8 | 8 | 28 h |
| US-010 | Fiche projet | 5 | 6 | 19 h |
| — | Transverse | — | 1 | 3 h |
| | **Total** | **31** | **37** | **125 h** |

## US-001 : Socle technique et intégration continue (EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-001 | [OPS] | Image Docker FrankenPHP avec PHP 8.6 | 4 h | — |
| TASK-002 | [OPS] | Compose : application et PostgreSQL | 3 h | TASK-001 |
| TASK-003 | [OPS] | Squelette Symfony 8.2 et API Platform 5 | 3 h | TASK-002 |
| TASK-004 | [OPS] | Vérifier Xdebug 8.6, arrêter la stratégie de couverture | 3 h | TASK-001 |
| TASK-005 | [OPS] | CI : style, analyse statique, couverture, OpenAPI | 4 h | TASK-003, TASK-004 |
| TASK-006 | [OPS] | Contrôle des dépendances entre modules | 3 h | TASK-003 |
| TASK-007 | [DOC] | README | 2 h | TASK-002 |
| TASK-008 | [TEST] | Test de démarrage | 2 h | TASK-003 |

**Total estimé** : 24 h

## US-003 : Import CSV rejouable (EPIC-001, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-009 | [DB] | Entités et migration, clés d'unicité de docs/03 | 5 h | TASK-003 |
| TASK-010 | [TEST] | Tests d'import, **écrits avant le code** | 4 h | TASK-009 |
| TASK-011 | [BE] | Lecture du format CSV commun | 4 h | TASK-010 |
| TASK-012 | [BE] | Import rejouable et compte rendu ligne par ligne | 5 h | TASK-011 |
| TASK-013 | [BE] | Opérations d'API et erreurs RFC 9457 | 4 h | TASK-012 |
| TASK-014 | [FE] | Écran de dépôt et compte rendu | 4 h | TASK-013 |
| TASK-015 | [TEST] | Test de navigateur : dépôt | 3 h | TASK-014 |
| TASK-016 | [DOC] | OpenAPI des opérations d'import | 1 h | TASK-013 |

**Total estimé** : 30 h

## US-005 : Calculs d'un projet (EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-017 | [TEST] | Tests des règles, **écrits avant le code** | 4 h | TASK-003 |
| TASK-018 | [TEST] | Tests des cas « non calculable » | 3 h | TASK-017 |
| TASK-019 | [CALC] | Module Pilotage : atterrissage, dérive, avancement | 5 h | TASK-018 |
| TASK-020 | [CALC] | « Non calculable » comme valeur de retour | 2 h | TASK-019 |
| TASK-021 | [BE] | Service d'indicateurs appelé par l'écran et l'API | 3 h | TASK-020 |
| TASK-022 | [OPS] | **Mesurer ADR-03 : cible de 2 secondes** | 4 h | TASK-021, TASK-012 |

**Total estimé** : 21 h

> L'ordre TASK-017 → TASK-018 → TASK-019 n'est pas une préférence : le `CLAUDE.md`
> du projet impose d'écrire les tests des règles de calcul **avant** le code.

## US-008 : Connexion et droits des deux profils (EPIC-001, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-023 | [DB] | Entités utilisateur, rôle et journal | 3 h | TASK-003 |
| TASK-024 | [TEST] | Matrice de droits, **écrite avant le code** | 5 h | TASK-023 |
| TASK-025 | [BE] | Authentification et session | 4 h | TASK-024 |
| TASK-026 | [BE] | Filtrage des listes **et des agrégats** | 5 h | TASK-025 |
| TASK-027 | [BE] | Masquage des totaux déductibles | 3 h | TASK-026 |
| TASK-028 | [FE] | Écran de connexion et redirection par profil | 4 h | TASK-025 |
| TASK-029 | [OPS] | En-têtes de sécurité | 2 h | TASK-003 |
| TASK-030 | [TEST] | Test de navigateur : connexion | 2 h | TASK-028 |

**Total estimé** : 28 h

## US-010 : Fiche projet (EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-031 | [BE] | Opération GET /api/projets/{id} | 3 h | TASK-021, TASK-026 |
| TASK-032 | [FE] | Fiche projet, maquette claire | 5 h | TASK-031 |
| TASK-033 | [FE] | Fiche projet, thème sombre | 3 h | TASK-032 |
| TASK-034 | [FE] | Cas « non calculable » et fraîcheur des données | 3 h | TASK-032, TASK-020 |
| TASK-035 | [TEST] | **Cohérence écran / API** — premier jalon de FR-014 | 3 h | TASK-032 |
| TASK-036 | [TEST] | Test de navigateur : fiche P001 | 2 h | TASK-033 |

**Total estimé** : 19 h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-037 | [OPS] | Vérifier les versions de la pile avant de figer `composer.json` | 3 h | TASK-003 |

**Total estimé** : 3 h

## Répartition par couche

| Couche | Tâches | Heures |
| --- | --- | --- |
| `[OPS]` DevOps | 9 | 29 h |
| `[TEST]` Tests | 9 | 28 h |
| `[BE]` Backend | 8 | 31 h |
| `[FE]` Interface | 5 | 19 h |
| `[DB]` Base de données | 2 | 8 h |
| `[CALC]` Calcul en PHP pur | 2 | 7 h |
| `[DOC]` Documentation | 2 | 3 h |
| | **37** | **125 h** |

Les tests pèsent autant que l'infrastructure : c'est la conséquence directe du
TDD exigé par la règle 07 et de la matrice de droits, qui est elle-même une
exigence non négociable du projet.

## Graphe des dépendances

```mermaid
graph TD
    T1["TASK-001<br/>Image Docker"] --> T2["TASK-002<br/>Compose"]
    T1 --> T4["TASK-004<br/>Xdebug"]
    T2 --> T3["TASK-003<br/>Symfony"]
    T2 --> T7["TASK-007<br/>README"]
    T3 --> T5["TASK-005<br/>CI"]
    T4 --> T5
    T3 --> T6["TASK-006<br/>Modules"]
    T3 --> T8["TASK-008<br/>Smoke"]
    T3 --> T29["TASK-029<br/>En-têtes"]
    T3 --> T37["TASK-037<br/>Versions"]

    T3 --> T9["TASK-009<br/>Entités import"]
    T9 --> T10["TASK-010<br/>Tests import"]
    T10 --> T11["TASK-011<br/>CSV"] --> T12["TASK-012<br/>Rejouable"]
    T12 --> T13["TASK-013<br/>API import"] --> T14["TASK-014<br/>Écran dépôt"] --> T15["TASK-015<br/>Navigateur"]
    T13 --> T16["TASK-016<br/>OpenAPI"]

    T3 --> T17["TASK-017<br/>Tests règles"]
    T17 --> T18["TASK-018<br/>Cas limites"] --> T19["TASK-019<br/>Module Pilotage"]
    T19 --> T20["TASK-020<br/>Non calculable"] --> T21["TASK-021<br/>Service"]
    T21 --> T22["TASK-022<br/>Mesure ADR-03"]
    T12 --> T22

    T3 --> T23["TASK-023<br/>Entités accès"]
    T23 --> T24["TASK-024<br/>Matrice droits"] --> T25["TASK-025<br/>Auth"]
    T25 --> T26["TASK-026<br/>Filtrage"] --> T27["TASK-027<br/>Masquage"]
    T25 --> T28["TASK-028<br/>Écran connexion"] --> T30["TASK-030<br/>Navigateur"]

    T21 --> T31["TASK-031<br/>API projet"]
    T26 --> T31
    T31 --> T32["TASK-032<br/>Fiche claire"]
    T32 --> T33["TASK-033<br/>Fiche sombre"] --> T36["TASK-036<br/>Navigateur"]
    T32 --> T34["TASK-034<br/>Non calculable"]
    T20 --> T34
    T32 --> T35["TASK-035<br/>Cohérence"]

    style T17 fill:#FCEBE9,stroke:#B3261E
    style T19 fill:#FCEBE9,stroke:#B3261E
    style T22 fill:#FDF0D5,stroke:#855300
    style T24 fill:#FCEBE9,stroke:#B3261E
    style T35 fill:#FCEBE9,stroke:#B3261E
```

**TASK-003 est le goulot** : dix tâches en dépendent. Elle est courte (3 h) et
doit être traitée en premier, juste après TASK-001 et TASK-002.

## Conventions

| | |
| --- | --- |
| Identifiant | `TASK-NNN`, continu, sans réemploi |
| Taille | 0,5 h à 8 h ; au-delà, découper |
| Statut | Suivi dans `.bmad/sprint-status.yaml` : `to-do`, `in-progress`, `done`, `blocked` |
| En cours | Au plus 2 tâches par personne |

Ces fichiers ne portent **aucun statut** : la source unique de vérité est
`.bmad/sprint-status.yaml`.
