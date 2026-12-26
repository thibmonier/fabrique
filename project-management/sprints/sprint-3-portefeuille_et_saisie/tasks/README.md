# Tâches — Sprint 3

30 tâches, **82 heures estimées**, pour 23 points. Les statuts vivent dans
`.bmad/sprint-status.yaml`, jamais ici : ces fiches ne portent que du contenu.

## Synthèse

| US | Titre | Points | Tâches | Heures |
| --- | --- | --- | --- | --- |
| US-009 | Liste des projets triée par dérive | 5 | 7 | 19 h |
| US-011 | Saisie du reste à faire par lot, historisée | 5 | 7 | 20 h |
| US-012 | Échéancier de facturation et alerte de retard | 5 | 6 | 18 h |
| US-013 | Staffing prévu à 8 semaines, ferme et provisoire | 5 | 6 | 19 h |
| US-016 | Thème clair par défaut et choix conservé | 3 | 3 | 5 h |
| — | Tâche transverse (contrat OpenAPI) | — | 1 | 1 h |
| **Total** | | **23** | **30** | **82 h** |

## US-009 : Liste des projets triée par dérive (EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-072 | `[TEST]` | Tests de la liste des projets contre le jeu de référence | 4 h | - |
| TASK-073 | `[BE]` | Vue de liste des projets, triée par dérive | 4 h | TASK-072 |
| TASK-074 | `[BE]` | Ressource API de la liste, et son contrat | 3 h | TASK-073 |
| TASK-075 | `[FE-WEB]` | Écran de la liste, conforme au tableau « Mes projets » | 4 h | TASK-073 |
| TASK-076 | `[FE-WEB]` | Les entrées de menu de la coquille | 1 h | - |
| TASK-077 | `[TEST]` | Droits de la liste, prouvés par mutation | 2 h | TASK-074 |
| TASK-078 | `[DOC]` | Documenter l'état vide et la dérive non calculable | 1 h | TASK-075 |

**Total estimé** : 19 h

## US-011 : Saisie du reste à faire par lot, historisée (EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-079 | `[TEST]` | Tests de la saisie du reste à faire et de son effet | 4 h | - |
| TASK-080 | `[BE]` | Enregistrer une saisie avec son auteur et sa date | 3 h | TASK-079 |
| TASK-081 | `[BE]` | Refuser une valeur négative, en français | 2 h | TASK-080 |
| TASK-082 | `[BE]` | Signaler un conflit de saisie concurrente | 3 h | TASK-080 |
| TASK-083 | `[FE-WEB]` | Formulaire de saisie par lot sur la fiche projet | 4 h | TASK-081 |
| TASK-084 | `[FE-WEB]` | Historique du lot : valeur, auteur, date | 2 h | TASK-083 |
| TASK-085 | `[TEST]` | Droits de la saisie, prouvés par mutation | 2 h | TASK-082 |

**Total estimé** : 20 h

## US-012 : Échéancier de facturation et alerte de retard (EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-086 | `[TEST]` | Tests de l'échéancier et du critère d'échéance | 4 h | - |
| TASK-087 | `[BE]` | Vue de l'échéancier : états et reste à facturer | 4 h | TASK-086 |
| TASK-088 | `[BE]` | Alerte de retard avec sa règle, sa valeur et son seuil | 2 h | TASK-087 |
| TASK-089 | `[BE]` | Ressource API de l'échéancier, et son contrat | 2 h | TASK-087 |
| TASK-090 | `[FE-WEB]` | Écran de l'échéancier, les deux thèmes | 4 h | TASK-087 |
| TASK-091 | `[TEST]` | Droits de l'échéancier, prouvés par mutation | 2 h | TASK-089 |

**Total estimé** : 18 h

## US-013 : Staffing prévu à 8 semaines, ferme et provisoire (EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-092 | `[TEST]` | Tests du staffing sur huit semaines | 4 h | - |
| TASK-093 | `[BE]` | Vue du staffing : ferme, provisoire, besoin non couvert | 4 h | TASK-092 |
| TASK-094 | `[BE]` | Absences sans motif, et périmètre du chef de projet | 3 h | TASK-093 |
| TASK-095 | `[FE-WEB]` | Écran du staffing d'après sa maquette | 4 h | TASK-093 |
| TASK-096 | `[BE]` | Ressource API du staffing, et son contrat | 2 h | TASK-093 |
| TASK-097 | `[TEST]` | Droits du staffing, prouvés par mutation | 2 h | TASK-096 |

**Total estimé** : 19 h

## US-016 : Thème clair par défaut et choix conservé (EPIC-002, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-098 | `[FE-WEB]` | Ouvrir en thème clair par défaut | 1 h | - |
| TASK-099 | `[TEST]` | Tests Panther des quatre scénarios vérifiables | 3 h | TASK-098 |
| TASK-100 | `[DOC]` | Documenter le thème clair par défaut et le scénario reporté | 1 h | TASK-098 |

**Total estimé** : 5 h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-101 | `[DOC]` | Régénérer le contrat OpenAPI et le commiter | 1 h | TASK-074, TASK-089, TASK-096 |

`TASK-037` (vérifier les versions de la pile avant de figer `composer.json`) reste
ouverte depuis le sprint 1 et n'est pas reprise ici : `US-002` a livré la veille
automatique, qui la rend largement caduque. À clore ou à requalifier.

## Dépendances

```mermaid
graph LR
    T072 --> T073
    T073 --> T074
    T073 --> T075
    T074 --> T077
    T075 --> T078
    T079 --> T080
    T080 --> T081
    T080 --> T082
    T081 --> T083
    T083 --> T084
    T082 --> T085
    T086 --> T087
    T087 --> T088
    T087 --> T089
    T087 --> T090
    T089 --> T091
    T092 --> T093
    T093 --> T094
    T093 --> T095
    T093 --> T096
    T096 --> T097
    T098 --> T099
    T098 --> T100
    T074 --> T101
    T089 --> T101
    T096 --> T101
```

## Répartition par type

| Type | Tâches | Heures |
| --- | --- | --- |
| `[BE]` | 11 | 32 h |
| `[TEST]` | 9 | 27 h |
| `[FE-WEB]` | 7 | 20 h |
| `[DOC]` | 3 | 3 h |

## Conventions

- Identifiant `TASK-NNN`, continu après `TASK-071`.
- Taille entre 0,5 h et 8 h. Au-delà, découper.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do`, `in-progress`, `done`, `blocked`.
- Les tâches `[TEST]` d'une règle de calcul précèdent son code, et la phase rouge est
  **constatée**, pas supposée.
- Chaque fiche porte la liste des scénarios d'acceptation qu'elle couvre : les 25
  scénarios des cinq stories le sont. C'est l'action de la rétrospective du sprint 2,
  née d'`US-004`, dont la moitié avait été oubliée sans que la porte le voie.
