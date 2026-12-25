# Tâches — Sprint 2 : Les chiffres s'expliquent

> Le statut de chaque tâche vit dans `.bmad/sprint-status.yaml`, jamais ici.
> Ce fichier ne porte que du contenu : périmètre, estimations et dépendances.

## Synthèse

| US | Titre | Points | Tâches | Heures |
| --- | --- | --- | --- | --- |
| US-007 | Statut d'un projet : seuils paramétrables et historique | 8 | 10 | 41 h |
| US-034 | Parité écran / API et contrat OpenAPI à jour | 5 | 7 | 24 h |
| US-004 | Correspondance d'identifiants et anomalies | 5 | 6 | 22 h |
| US-002 | Veille des versions et des avis de sécurité | 3 | 5 | 16 h |
| US-006 | Marges vendue et à terminaison, avec détail du calcul | 3 | 5 | 15 h |
| — | Tâche technique transverse | — | 1 | 3 h |
| **Total** | | **24** | **34** | **121 h** |

## US-007 : Statut d'un projet (EPIC-001, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-038 | `[TEST]` | Tests des six critères de statut contre le jeu de référence | 5 h | - |
| TASK-039 | `[BE]` | Les seuils de statut deviennent des paramètres | 4 h | TASK-038 |
| TASK-040 | `[BE]` | Critères de dérive et d'écart de marge | 4 h | TASK-039 |
| TASK-041 | `[BE]` | Critères d'échéance non facturée et de reste à faire non actualisé | 4 h | TASK-039 |
| TASK-042 | `[BE]` | Critères de consommé supérieur au vendu et de point hebdomadaire manquant | 4 h | TASK-039 |
| TASK-043 | `[BE]` | Le statut agrège les six critères et porte ses motifs | 3 h | TASK-040, TASK-041, TASK-042 |
| TASK-044 | `[DB]` | Table d'historique des statuts et sa migration | 3 h | - |
| TASK-045 | `[BE]` | Enregistrement du statut à chaque calcul | 3 h | TASK-043, TASK-044 |
| TASK-046 | `[FE-WEB]` | Pastille de statut et ses motifs sur la fiche projet | 6 h | TASK-043 |
| TASK-047 | `[TEST]` | Droits et parité écran / API du statut | 5 h | TASK-045, TASK-046 |

**Total estimé : 41 h**

Les tests précèdent le code : `docs/02` décrit six critères, l'application n'en applique
qu'un. Écrire d'abord les tests est ce qui rend les cinq autres absents visibles.

`src/Pilotage/DriftThreshold.php` est absorbé par TASK-039, pas doublé : il porte déjà un
commentaire `shortcut:` annonçant que ses seuils doivent devenir de la configuration quand
`US-007` apporterait les cinq autres critères.

## US-034 : Parité écran / API et contrat OpenAPI (EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-054 | `[TEST]` | Étendre la parité écran / API aux opérations du sprint 2 | 4 h | - |
| TASK-055 | `[BE]` | Combler les écarts de parité constatés | 5 h | TASK-054 |
| TASK-056 | `[DOC]` | Décrire dans OpenAPI les ressources non documentées | 3 h | - |
| TASK-057 | `[TEST]` | Conformité des erreurs à la RFC 9457 sur toutes les ressources | 3 h | TASK-056 |
| TASK-058 | `[BE]` | Filtres et tri de l'API alignés sur l'écran | 3 h | TASK-055 |
| TASK-059 | `[TEST]` | Droits identiques pour l'écran, l'API et les exports | 3 h | TASK-055 |
| TASK-060 | `[DOC]` | Exemples de requêtes et de réponses dans OpenAPI | 3 h | TASK-056 |

**Total estimé : 24 h**

La règle 5 du projet nomme trois canaux : écran, API et exports. Les exports n'ont jamais
été comparés aux deux autres ; TASK-059 le fait.

## US-004 : Correspondance d'identifiants et anomalies (EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-048 | `[TEST]` | Tests de correspondance d'identifiants et d'anomalies | 4 h | - |
| TASK-049 | `[BE]` | Correspondance d'identifiants à l'import | 4 h | TASK-048 |
| TASK-050 | `[BE]` | Anomalies nommées et leur niveau de gravité | 4 h | TASK-049 |
| TASK-051 | `[BE]` | Rapport d'anomalies d'un import exposé par l'API | 3 h | TASK-050 |
| TASK-052 | `[FE-WEB]` | Écran du rapport d'anomalies | 4 h | TASK-051 |
| TASK-053 | `[TEST]` | Droits sur le rapport d'anomalies | 3 h | TASK-051, TASK-052 |

**Total estimé : 22 h**

L'API précède l'écran (TASK-051 avant TASK-052) pour que « disponible par l'API et décrite
dans OpenAPI » soit tenu dès l'origine, et non ajouté après coup.

## US-002 : Veille des versions et des avis de sécurité (EPIC-001, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-061 | `[OPS]` | Relevé des versions et des avis de sécurité | 5 h | - |
| TASK-062 | `[OPS]` | Analyse de compatibilité et de criticité | 4 h | TASK-061 |
| TASK-063 | `[OPS]` | Workflow planifié qui ouvre une seule issue | 4 h | TASK-062 |
| TASK-064 | `[DOC]` | Procédure de mise à jour dans le README | 2 h | TASK-063 |
| TASK-065 | `[TEST]` | Test du relevé sur un échantillon figé | 1 h | TASK-062 |

**Total estimé : 16 h**

ADR-08 écarte Renovate pour le prototype : seuls `composer audit`, `composer outdated`,
`npm audit` et la version de l'image Docker sont utilisés. Aucune dépendance nouvelle.

## US-006 : Marges vendue et à terminaison (EPIC-001, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-066 | `[TEST]` | Tests d'affichage des marges et du détail du calcul | 3 h | - |
| TASK-067 | `[FE-WEB]` | Cartes Marge vendue et Marge à terminaison | 4 h | TASK-066 |
| TASK-068 | `[FE-WEB]` | Détail du calcul ouvert depuis le chiffre | 4 h | TASK-067 |
| TASK-069 | `[BE]` | Masquage du coût journalier dans le détail | 2 h | TASK-068 |
| TASK-070 | `[TEST]` | Mutations prouvant le masquage du détail | 2 h | TASK-069 |

**Total estimé : 15 h**

Le calcul des deux marges et leur exposition par l'API sont livrés depuis `US-005` ; le
masqueur de coût depuis `US-008`. Il ne reste que l'affichage et le détail, d'où les 3 points.

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-071 | `[OPS]` | La CI échoue si le contrat OpenAPI diverge du code | 3 h | TASK-056 |

**Total estimé : 3 h**

`var/openapi.yaml` est généré en CI puis ignoré. Sans cette tâche, « décrite dans OpenAPI »
reste une intention que rien ne vérifie — exactement ce qu'était « parité écran / API »
avant `US-008`.

## Dépendances

```mermaid
graph LR
    subgraph US007["US-007 — Statut"]
        T038[TASK-038 tests] --> T039[TASK-039 seuils]
        T039 --> T040[TASK-040 dérive]
        T039 --> T041[TASK-041 retards]
        T039 --> T042[TASK-042 dépassement]
        T040 --> T043[TASK-043 agrégation]
        T041 --> T043
        T042 --> T043
        T044[TASK-044 table] --> T045[TASK-045 écriture]
        T043 --> T045
        T043 --> T046[TASK-046 pastille]
        T045 --> T047[TASK-047 droits]
        T046 --> T047
    end
    subgraph US034["US-034 — Parité"]
        T054[TASK-054 tests] --> T055[TASK-055 écarts]
        T055 --> T058[TASK-058 filtres]
        T055 --> T059[TASK-059 exports]
        T056[TASK-056 OpenAPI] --> T057[TASK-057 RFC 9457]
        T056 --> T060[TASK-060 exemples]
    end
    subgraph US004["US-004 — Anomalies"]
        T048[TASK-048 tests] --> T049[TASK-049 correspondance]
        T049 --> T050[TASK-050 anomalies]
        T050 --> T051[TASK-051 API]
        T051 --> T052[TASK-052 écran]
        T051 --> T053[TASK-053 droits]
        T052 --> T053
    end
    subgraph US002["US-002 — Veille"]
        T061[TASK-061 relevé] --> T062[TASK-062 analyse]
        T062 --> T063[TASK-063 workflow]
        T062 --> T065[TASK-065 test]
        T063 --> T064[TASK-064 procédure]
    end
    subgraph US006["US-006 — Marges"]
        T066[TASK-066 tests] --> T067[TASK-067 cartes]
        T067 --> T068[TASK-068 détail]
        T068 --> T069[TASK-069 masquage]
        T069 --> T070[TASK-070 mutations]
    end
    T056 --> T071[TASK-071 porte OpenAPI]
```

### Fichiers partagés à surveiller

| Fichier | Tâches concernées | Précaution |
| --- | --- | --- |
| `templates/acces/projet.html.twig` | TASK-046, TASK-067, TASK-068 | Séquencer : `US-007` puis `US-006`, jamais en parallèle |
| `var/openapi.yaml` | TASK-051, TASK-056, TASK-060, TASK-071 | Un seul rédacteur à la fois |
| `tests/Acces/ChannelParityTest.php` | TASK-047, TASK-053, TASK-054 | TASK-054 pose le cadre, les deux autres l'étendent |
| `.github/workflows/ci.yml` | TASK-063, TASK-071 | Séquencer |
| `.bmad/sprint-status.yaml` | toutes | Un seul rédacteur, comme au sprint 1 |

## Répartition par type

| Type | Tâches | Heures |
| --- | --- | --- |
| `[BE]` Backend | 12 | 43 h |
| `[TEST]` Tests | 10 | 33 h |
| `[FE-WEB]` Frontend Web | 4 | 18 h |
| `[OPS]` DevOps | 4 | 16 h |
| `[DOC]` Documentation | 3 | 8 h |
| `[DB]` Base de données | 1 | 3 h |
| **Total** | **34** | **121 h** |

## Conventions

- Identifiant `TASK-NNN`, continu avec le sprint 1 qui s'arrête à `TASK-037`.
- Taille entre 0,5 h et 8 h. Au-delà, la tâche est découpée.
- Statuts suivis dans `.bmad/sprint-status.yaml` : `to-do`, `in-progress`, `done`, `blocked`.
- Les tâches `[TEST]` d'une règle de calcul précèdent son code, comme l'impose le CLAUDE.md.
