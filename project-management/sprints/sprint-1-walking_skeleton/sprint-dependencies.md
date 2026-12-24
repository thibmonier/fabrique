# Sprint 1 — Dépendances

## Dépendances internes au sprint

| Story | Bloquée par | Dans ce sprint ? |
| --- | --- | --- |
| US-001 | — | — |
| US-003 | US-001 | Oui |
| US-005 | US-001, US-003 | Oui |
| US-008 | US-001 | Oui |
| US-010 | US-005, US-008 | Oui |

Toutes les dépendances des stories sélectionnées sont **internes au sprint** :
aucune n'attend une story d'un sprint ultérieur. Le sprint est donc exécutable
sans blocage externe.

## Dépendances sortantes

Ces stories, hors sprint, attendent le sprint 1 :

| Story en attente | Attend | Sprint visé |
| --- | --- | --- |
| US-002 Veille des versions | US-001 | sprint-2 |
| US-004 Correspondances d'identifiants | US-003 | sprint-2 |
| US-006 Marges | US-005 | sprint-2 |
| US-007 Statut d'un projet | US-005 | sprint-2 |
| US-034 Parité écran / API | US-001, US-008 | sprint-2 |
| US-013 Staffing | US-003 | sprint-4 |
| US-011 Reste à faire | US-010 | sprint-3 |
| US-021 Notes | US-010 | sprint-4 |
| US-033 Déploiement | US-001 | sprint-7 |

## Dépendances externes au projet

| Dépendance | Nature | Risque |
| --- | --- | --- |
| Image FrankenPHP pour PHP 8.6 | Extensions disponibles à vérifier | CT-02 |
| Xdebug pour PHP 8.6 | Une seule préversion connue au 8 septembre 2026 | R-16, CT-16 |
| Symfony 8.2, API Platform 5 | Versions datées de décembre 2026, à vérifier avant de figer `composer.json` | NFR-026 |

Aucune de ces dépendances ne bloque le démarrage : toutes se vérifient dans
US-001, qui est la première story du sprint.
