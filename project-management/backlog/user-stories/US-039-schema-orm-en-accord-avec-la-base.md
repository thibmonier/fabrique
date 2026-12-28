# US-039 — Le schéma ORM en accord avec la base

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-002 Directeur (fonction d'administration) |
| Points | 5 |
| MoSCoW | Should |
| Sprint | *non planifié* |

## Card

> En tant que **équipe de développement**,
> je veux **que `doctrine:schema:validate` dise la vérité et soit vérifié par l'intégration continue**,
> afin de **voir une dérive entre le mapping et la base le jour où elle apparaît, au lieu de la découvrir en voulant l'utiliser**.

## Conversation

Découvert le 28/12/2026, pendant `TASK-132` du sprint 5. `doctrine:schema:validate` répond
« The database schema is not in sync with the current mapping file », et répondait déjà cela avant
toute migration de ce sprint.

La cause est structurelle, pas accidentelle : **le projet compte cinq entités ORM pour dix-neuf
tables**. Le reste du schéma est créé et maintenu par des migrations écrites à la main.
`doctrine:schema:update --dump-sql` demande donc de supprimer les quatorze tables que l'ORM ne
connaît pas — `echeances`, `collaborateurs`, `affectations`, `ca_mensuel` et les autres — plus trois
index et trois ajustements sur des tables qui, elles, ont bien une entité.

Personne ne l'avait vu parce que **la CI ne lance que `doctrine:migrations:migrate`**, jamais
`doctrine:schema:validate`.

Deux chemins, et c'est un choix à faire, pas un correctif évident :

| Chemin | Ce qu'il implique |
| --- | --- |
| Donner une entité ORM aux quatorze tables | Le mapping devient complet, mais le calcul reste du PHP pur : les entités ne serviraient qu'à décrire le schéma, et `docs/05` dit que les modules lisent en SQL |
| Déclarer ces tables hors mapping | `schema:validate` redevient vrai sans mentir sur l'architecture ; il faut alors un second contrôle pour ce que l'ORM ne couvre pas |

Les trois ajustements sur les tables qui ont une entité (`imports`, `import_findings`,
`utilisateurs`, `journal_acces`) sont de vraies dérives, à corriger quel que soit le chemin retenu.

## Confirmation

```gherkin
Scénario: Le schéma est en accord avec le mapping
  Étant donné une base à jour de ses migrations
  Quand la CI lance doctrine:schema:validate
  Alors elle répond que le schéma est en accord avec le mapping

Scénario: Une dérive est arrêtée avant la fusion
  Étant donné une entité dont une colonne ne correspond plus à la base
  Quand la CI s'exécute sur la pull request
  Alors elle échoue en nommant la table et la colonne

Scénario: Une table hors mapping ne déclenche pas de suppression
  Étant donné une table créée par une migration écrite à la main
  Quand on demande à Doctrine ce qu'il changerait
  Alors il ne propose pas de la supprimer
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Aucune |
| API | Aucune |
| Persistance | Le mapping et la base disent la même chose, ou les tables hors mapping sont déclarées comme telles |
| Intégration continue | `doctrine:schema:validate` est lancé sur chaque pull request et échoue en cas de dérive |

## Notes techniques

`TASK-132` du sprint 5 portait le critère « `doctrine:schema:validate` reste vert après son
application ». Ce critère a été retiré le 28/12/2026, parce qu'il exigeait un vert qui n'a jamais
existé. La trace est dans la fiche de la tâche.

## Traceability

**Implements**: NFR-010, NFR-018
