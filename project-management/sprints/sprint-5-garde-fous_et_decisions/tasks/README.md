# Tâches — Sprint 5 : la CI arrête ce que les audits trouvaient

37 tâches, 56,5 h estimées. **Dix d'entre elles sont les actions de la rétrospective du sprint 4**,
qui exige qu'une action porte un `TASK-xxx` dans `.bmad/sprint-status.yaml` avant le premier jour,
ou qu'elle n'existe pas. Six actions du sprint 3 sont mortes faute de cette règle.

## Synthèse

| Bloc | Tâches | Heures | Ce qu'il ferme |
| --- | --- | --- | --- |
| Actions 1, 2, 6, 7, 8, 9 | 9 | 9,5 h | Six actions, dont trois héritées du sprint 3 |
| Actions 3, 4, 5 | 10 | 17 h | Les bloquants 1, 2 et 4 deviennent visibles par la CI |
| Action 10 et bloquants 3 et 5 | 9 | 13 h | Les bloquants 3 et 5, et l'arbitrage `ADR-06` |
| US-038 | 5 | 10 h | 5 points |
| US-024 | 4 | 7 h | 3 points |
| **Total** | **37** | **56,5 h** | **Cinq bloquants sur cinq, cible de trois** |

## Action 1 — Le journal des changements

Action 1 de la rétrospective, et action 1 non faite du sprint 3. Trois sprints de retard pour
trente minutes de travail : le report n'a plus d'argument.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-130 | `[DOC]` | Écrire CHANGELOG.md au format Keep a Changelog, sprints 1 à 4 | 1 h | - |
| TASK-131 | `[OPS]` | Contrôle d'intégration continue de la section Unreleased du CHANGELOG | 1 h | TASK-130 |

**Total estimé** : 2 h

## Action 2 — L'index des échéances

Action 2, et action 4 non faite du sprint 3. Une migration et un test de plan de requête.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-132 | `[DB]` | Index (projet_id, date_prévue) sur échéances : migration | 1 h | - |
| TASK-133 | `[TEST]` | Le plan de requête de l'échéancier utilise l'index | 1 h | TASK-132 |

**Total estimé** : 2 h

## Action 3 — L'image de production, tenue par la CI

Ferme le **bloquant 1** et le rend visible par la CI. `.dockerignore` passe en liste blanche :
aujourd'hui, tout fichier nouveau entre dans l'image sauf si quelqu'un pense à l'exclure.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-134 | `[DOC]` | docs/05 : ce que l'emploi image de production vérifie, et .dockerignore en liste blanche | 1 h | - |
| TASK-135 | `[OPS]` | `.dockerignore` en liste blanche et l'emploi vérifie /santé, /connexion et un actif | 2 h | TASK-134 |
| TASK-136 | `[TEST]` | Preuve rouge : l'ancien .dockerignore rend l'emploi image de production rouge | 1 h | TASK-135 |

**Total estimé** : 4 h

## Action 4 — Décision et code, reliés par un contrôle

Ferme le **bloquant 4**. `US-036` a livré ce que `ADR-06` écarte en toutes lettres, et rien ne l'a
vu. La cause est qu'aucun lien mécanique ne relie une décision à son code.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-137 | `[DOC]` | docs/05 : tout paquet déclaré, et le champ Décisions applicables des stories | 1 h | - |
| TASK-138 | `[OPS]` | check-decision-coherence.php : un paquet non nommé dans docs/05 ou un ADR | 2 h | TASK-137 |
| TASK-139 | `[OPS]` | Le même contrôle exige Décisions applicables dans toute story ready-for-dev | 1 h | TASK-138 |
| TASK-140 | `[TEST]` | Preuve rouge : un paquet non déclaré et une story sans décisions | 1 h | TASK-139 |

**Total estimé** : 5 h

## Action 5 — La porte mesure, elle ne constate plus

Ferme le **bloquant 2**, et c'est la condition posée par la rétrospective : « comparer à la
maquette » devient une mesure. Reprend `TASK-129`, non faite au sprint 4.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-141 | `[OPS]` | check-screen-composition.php : chaque écran porte les régions que docs/04 lui attribue | 3 h | - |
| TASK-142 | `[TEST]` | Panther : hauteurs et espacements extraits de la maquette, comparés à l'écran | 3 h | TASK-141 |
| TASK-143 | `[TEST]` | Preuve rouge : UI-B1 et UI-M1 réintroduits rendent la mesure rouge | 2 h | TASK-142 |

**Total estimé** : 8 h

## Action 9 — Une phrase de méthode pour tout chiffre

Quatre chiffres faux communiqués au sprint 4, et ceux qui ont tenu venaient tous d'une commande.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-144 | `[DOC]` | CLAUDE.md : une phrase de méthode pour tout chiffre communiqué | 1 h | - |

**Total estimé** : 1 h

## Action 6 — La documentation d'API fausse disparaît

Arbitrée par le Product Owner. 27 lignes pour 14 opérations, non modifiées depuis le 24/12/2026.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-145 | `[DOC]` | Remplacer architecture/api.md par un renvoi à docs/openapi.yaml | 0,5 h | - |

**Total estimé** : 0,5 h

## Action 7 — La pyramide des tests, écrite telle qu'elle est

Action 7, et action 2 non faite du sprint 3 : trois sprints sans trancher. 26,7 / 64,6 / 8,8 contre
les 70 % visés par la règle 07.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-146 | `[DOC]` | docs/05 : la répartition réelle de la pyramide des tests et sa raison | 1 h | - |
| TASK-147 | `[OPS]` | Seuil de non-régression de la pyramide des tests en intégration continue | 2 h | TASK-146 |

**Total estimé** : 3 h

## Action 8 — `US-006` amendée

Arbitrée par le Product Owner : amender plutôt que livrer la route. Le `markTestSkipped` traverse
sa troisième clôture de sprint.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-148 | `[DOC]` | Amender US-006 et supprimer le markTestSkipped de ChannelParityTest | 1 h | - |

**Total estimé** : 1 h

## Action 10 — `ADR-06` amendé vers le SVG serveur

Arbitrée par le Product Owner le 27/12/2026. L'ADR acte ce qui est livré et dit ce que la décision
coûte : pas d'infobulle au survol sans JavaScript.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-149 | `[DOC]` | ADR-06 remplacé par le SVG serveur, et docs/05 mis en accord | 1 h | - |
| TASK-150 | `[TEST]` | Droits et absence de coût du graphique de consommation | 2 h | TASK-149 |

**Total estimé** : 3 h

## Bloquant 3 — Les calculs rentrent dans `src/Pilotage`

Ferme le **bloquant 3** et le rend visible par la CI. `CLAUDE.md` exige qu'une règle vive à un seul
endroit ; deux y échappaient.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-151 | `[DOC]` | docs/02 porte l'écart de marge et la part facturée | 1 h | - |
| TASK-152 | `[BE]` | Les deux règles quittent src/Web pour src/Pilotage | 2 h | TASK-151 |
| TASK-153 | `[TEST]` | Les deux règles contre data/résultats_attendus.json | 1 h | TASK-152 |
| TASK-154 | `[OPS]` | check-calculation-location.php : un calcul hors src/Pilotage devient rouge | 2 h | TASK-152 |

**Total estimé** : 6 h

## Bloquant 5 — Le lot devient une liste fermée

Ferme le **bloquant 5**, ouvert depuis le sprint 3. « Recete » est accepté et fait dériver la marge
de +12,3 % à +15,5 % sans aucun message.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-155 | `[DOC]` | docs/03 : la liste fermée des lots ; docs/04 : l'écart U-01 clos et date | 1 h | - |
| TASK-156 | `[BE]` | Le lot validé côté serveur, à l'écran, à l'API et à l'import | 2 h | TASK-155 |
| TASK-157 | `[TEST]` | Recete refuse, et la marge ne dérive plus | 1 h | TASK-156 |

**Total estimé** : 4 h

## US-038 — Une intégration continue proportionnée au changement (5 points)

Epic EPIC-005. Détection de périmètre et parallélisation : les deux parts qui restaient après la
scission du 27/12/2026, qui a ramené la CI de 1 h 18 à 4 minutes.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-158 | `[DOC]` | docs/05 : la détection de périmètre et la parallélisation de la CI | 1 h | - |
| TASK-159 | `[OPS]` | Un changement purement documentaire n'execute pas la suite de tests | 3 h | TASK-158 |
| TASK-160 | `[OPS]` | Paralléliser style, PHPStan, Deptrac et le contrat OpenAPI | 3 h | TASK-158 |
| TASK-161 | `[TEST]` | Preuve : un commit documentaire passe sans la suite, un commit de code l'exécute | 2 h | TASK-159, TASK-160 |
| TASK-162 | `[REV]` | Revue de US-038 | 1 h | TASK-161 |

**Total estimé** : 10 h

## US-024 — Page utile sans alerte (3 points)

Epic EPIC-004, persona P-001. Maquette : `accueil-chef-de-projet.html`, clair et sombre. Éprouve la
mesure de fidélité posée par `TASK-142`.

| ID | Type | Tâche | Estimation | Dépend de |
| --- | --- | --- | --- | --- |
| TASK-163 | `[BE]` | Jalons à venir et échéances dans la même réponse | 2 h | - |
| TASK-164 | `[FE-WEB]` | L'accueil sans alerte affiche le contenu utile | 2 h | TASK-163 |
| TASK-165 | `[TEST]` | Panther, clair et sombre : aucun cadre vide, bascule sans rechargement | 2 h | TASK-164 |
| TASK-166 | `[REV]` | Revue de US-024 | 1 h | TASK-165 |

**Total estimé** : 7 h

## Répartition par couche

| Type | Tâches | Heures |
| --- | --- | --- |
| `[OPS]` | 9 | 19 h |
| `[TEST]` | 10 | 16 h |
| `[DOC]` | 11 | 10,5 h |
| `[BE]` | 3 | 6 h |
| `[REV]` | 2 | 2 h |
| `[FE-WEB]` | 1 | 2 h |
| `[DB]` | 1 | 1 h |

Les tâches de documentation pèsent lourd, et c'est voulu : la règle 3 du projet veut qu'une
évolution modifie d'abord la spécification. Chaque chaîne du sprint commence donc par un document.

## Conventions

- Identifiant `TASK-[NNN]`, continu depuis `TASK-129`, dernière tâche du sprint 4.
- Taille de 0,5 h à 8 h. Au-delà, la tâche se découpe.
- Les statuts vivent dans `.bmad/sprint-status.yaml` (`to-do | in-progress | review | done | blocked`),
  jamais dans ces fichiers.
- Les 28 tâches sans story sont enregistrées sous `cross_cutting_tasks`, jamais sous une story.
- Une tâche nommée « preuve rouge » n'est pas terminée tant que le contrôle n'a pas été **vu** rouge,
  journal d'exécution à l'appui, puis remis au vert.
