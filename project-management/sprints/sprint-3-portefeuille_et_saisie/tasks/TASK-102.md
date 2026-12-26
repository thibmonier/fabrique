# TASK-102 — Ressource API de la saisie du reste à faire, et son contrat

| | |
| --- | --- |
| Type | `[BE] Backend` |
| User story | US-011 |
| Estimation | 3 h |
| Dépend de | TASK-080, TASK-081, TASK-082 |
| Créée le | 2026-12-26 |

## Description

`PUT /api/projets/{id}/lots/{lot}/reste-a-faire`, le critère d'API de la story, qu'aucune
des sept premières fiches ne couvrait. Mêmes règles et mêmes droits que l'écran : refus
d'une valeur négative, conflit de saisie concurrente, auteur et date conservés. Étendu à
`ChannelParityTest`. Décrit dans le contrat OpenAPI, régénéré par `TASK-101`.

Ajoutée après coup : la décomposition initiale d'US-011 omettait la couche API, alors que
la définition de terminé du projet exige qu'une fonction soit disponible par l'API et
décrite dans OpenAPI. Quatrième fois de ce projet qu'une fiche dit moins que sa story.

## Fichiers à créer ou modifier

- `src/Web/Api/RemainingWorkResource.php`
- `src/Web/Api/Contract/OperationCatalog.php`
- `tests/Acces/ChannelParityTest.php`

## Critères de validation

- [ ] L'écriture par l'API produit le même effet que l'écran, vérifié par parité
- [ ] Valeur négative refusée en français, message identique à celui de l'écran
- [ ] Conflit de saisie concurrente signalé par l'API comme par l'écran
- [ ] Droits identiques à ceux de l'écran, prouvés par mutation
- [ ] Erreurs RFC 9457

## Scénarios d'acceptation couverts

Saisie sur un lot · Ajustement par le directeur · Valeur négative · Saisie concurrente
