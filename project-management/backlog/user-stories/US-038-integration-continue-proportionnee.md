# US-038 — Une intégration continue proportionnée au changement

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Should |
| Sprint | *non planifié* |

## Card

> En tant que **équipe de développement**,
> je veux **que l'intégration continue adapte ses contrôles à la nature du changement et s'exécute en parallèle**,
> afin de **garder une boucle de vérification utilisable au lieu d'attendre plus d'une heure pour une correction de documentation**.

## Conversation

Le temps d'exécution a presque décuplé en quatre sprints, sur un seul emploi séquentiel :

| Sprint | Tête | Durée |
| --- | --- | --- |
| 1 | — | ~8 min |
| 2 | — | ~15 min |
| 3 | — | ~23 min |
| 4, avant la dernière vague | `648dbfb` | ~29 min |
| 4, après | `6072fe6` | **1 h 18 min 49 s** |

La cause n'est pas une anomalie : la couverture de branches sous Xdebug porte sur plus de 1 100 tests,
dont une cinquantaine pilotent un vrai navigateur. Le coût est le prix de garanties que le projet a
choisies — il n'est pas question de les retirer, mais de ne pas les payer quand elles ne prouvent rien.

### Première part livrée le 27/12/2026 : la couverture sort du chemin des pull requests

Le Product Owner a tranché le premier levier, avant que la story soit planifiée, parce que la
couverture de chemins bloquait le travail courant. L'audit technique a établi où va le temps :

| Mesure | Valeur |
| --- | --- |
| Part de l'étape « tests et couverture » dans la durée totale | **98 %** — 4 736 s sur 4 837 |
| `StatusAccessTest::…DirectorSeesTheStatusOfEveryProjectOnBothChannels` sous couverture de chemins | **2 175 s** |
| Le même test sans couverture | **0,5 s** |
| Le même test avec la seule couverture de lignes | **7,2 s** |
| Part des soixante tests de navigateur | **3,4 %** |

Ce qui a changé dans `.github/workflows/ci.yml` :

- Le job `quality` exécute la suite **nue** — `php -d memory_limit=2G bin/phpunit`, sans Xdebug ni
  `--coverage-*`. `pathCoverage="true"` reste dans `phpunit.xml.dist`, que PHPUnit ne lit que
  lorsqu'une couverture est demandée : la configuration n'a pas de variante.
- Un job `coverage` refait la même suite instrumentée, sur `push` vers `main` et sur un `schedule:`
  quotidien, puis applique les trois seuils inchangés.
- `quality` et `production-image` sautent les exécutions planifiées : la nuit ne mesure que la
  couverture.

Ce que cela expose est inscrit dans `docs/05-architecture.md` : les trois seuils cessent d'être une
porte de fusion. Une *pull request* qui fait tomber la couverture sous son seuil est fusionnable, et
la chute se découvre sur `main`, au plus tard le lendemain.

Reste donc à faire, pour cette story : **la détection de périmètre** — une modification purement
documentaire ne doit pas payer la suite entière — et **la parallélisation** du reste.

Questions ouvertes, à trancher avec le Product Owner :

- Quel plafond de durée vise-t-on pour un changement de code complet ? 20 minutes, 30 ?
- Les tests de navigateur restent-ils sur chaque poussée, ou seulement avant la fusion ?
- Accepte-t-on de dupliquer l'image entre emplois, ou faut-il un cache partagé ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Une intégration continue proportionnée
  Scénario: Un changement de code est vérifié en parallèle
    Étant donné une poussée qui modifie du code de `src/` et ses tests
    Quand l'intégration continue s'exécute
    Alors le style, l'analyse statique, les dépendances entre modules et les tests s'exécutent dans des emplois parallèles
    Et le verdict global reste rouge si l'un d'eux échoue
    Et la durée totale est inférieure à la moitié de celle de l'exécution séquentielle équivalente
```

### Scénarios alternatifs

```gherkin
Scénario: Un changement de documentation seule
    Étant donné une poussée qui ne modifie que des fichiers de `docs/`, `project-management/` ou `design/`
    Quand l'intégration continue s'exécute
    Alors les tests, la couverture et les tests de navigateur ne s'exécutent pas
    Et les garde-fous qui lisent ces fichiers s'exécutent : couverture des scénarios, maquette avant code
    Et le verdict est vert sans avoir construit l'image applicative
```

```gherkin
Scénario: Un changement de maquette seule
    Étant donné une poussée qui ne modifie que `design/maquettes/`
    Quand l'intégration continue s'exécute
    Alors le garde-fou « maquette avant code » s'exécute
    Et les tests de calcul ne s'exécutent pas
```

```gherkin
Scénario: Un changement mixte
    Étant donné une poussée qui modifie à la fois `docs/` et `src/`
    Quand l'intégration continue s'exécute
    Alors tous les contrôles s'exécutent, comme pour un changement de code
```

### Scénarios d'erreur

```gherkin
Scénario: Un emploi parallèle échoue
    Étant donné une poussée dont l'analyse statique échoue et dont les tests passent
    Quand l'intégration continue s'exécute
    Alors le verdict global est rouge
    Et le rapport nomme l'emploi en échec sans attendre la fin des autres
```

```gherkin
Scénario: La détection de périmètre se trompe
    Étant donné une poussée que la détection classe comme « documentation seule » alors qu'elle touche du code
    Quand la fusion est demandée
    Alors une vérification complète est exigée avant la fusion
    Et le contournement n'est pas possible par la seule détection de périmètre
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Aucune |
| API | Aucune |
| Persistance | Aucune |

## Notes techniques

- La détection de périmètre se fait sur les chemins modifiés, jamais sur le message de commit : un
  message est déclaratif, un chemin est un fait.
- La vérification complète reste exigée avant la fusion, quelle que soit la détection : la porte de
  fusion ne doit pas pouvoir se contourner en ne touchant que de la documentation dans la dernière
  poussée. C'est le scénario d'erreur ci-dessus, et il est le cœur de la story.
- Pistes à évaluer, non tranchées : emplois parallèles pour style / analyse statique / Deptrac /
  tests ; découpage des tests par groupe (`panther` à part) ; cache de l'image entre emplois ;
  couverture mesurée seulement sur le code concerné ou seulement avant la fusion.
- Les trois garde-fous existants — couverture des scénarios, maquette avant code, contrat OpenAPI —
  sont rapides et lisent des fichiers de spécification : ils s'exécutent dans tous les cas.
- Ne pas affaiblir les seuils de couverture (NFR-010) ni retirer un contrôle : cette story change
  **quand** et **comment** les contrôles s'exécutent, jamais **ce qu'ils exigent**.

## Dépendances

| Sens | Stories |
| --- | --- |
| Dépend de | Aucune |
| Bloque | Aucune |

## Traceability

**Implements**: NFR-009, NFR-010.

## INVEST

| Critère | Tenu |
| --- | --- |
| Independent | Oui — aucune story ne l'attend, elle ne touche que `.github/workflows/` et `scripts/ci/` |
| Negotiable | Oui — les pistes de parallélisation sont ouvertes, seul le résultat est spécifié |
| Valuable | Oui — la boucle de vérification redevient utilisable, et la règle 12 l'exige |
| Estimable | Oui — 5 points |
| Small | Oui |
| Testable | Oui — la durée se mesure, et le périmètre d'exécution se lit dans le rapport d'exécution |
