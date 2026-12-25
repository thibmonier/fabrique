# TASK-049 — Correspondance d'identifiants à l'import

| | |
| --- | --- |
| Type | `[BE]` Backend |
| User story | US-004 |
| Estimation | 4 h |
| Dépend de | TASK-048 |
| Créée le | 2026-12-25 |

## Description

Rapprocher les identifiants d'un fichier du référentiel existant, et dire clairement ce qui
ne se rapproche pas. L'import reste rejouable : deux fois le même fichier donne le même
résultat, ce que `US-003` a établi avec `ON CONFLICT … RETURNING (xmax = 0)`.

La normalisation — espaces, casse — est explicite et documentée, parce qu'un rapprochement
silencieux est une source d'erreur invisible.

## Fichiers à créer ou modifier

- `src/Integration/Import/IdentifierMatcher.php`
- `src/Integration/Import/`

## Critères de validation

- [ ] Les tests de TASK-048 passent
- [ ] Les règles de normalisation sont documentées dans `docs/03`
- [ ] Un import rejoué ne crée pas de doublon et ne change pas le compte d'anomalies
