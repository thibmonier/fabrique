# TASK-099 — Tests Panther des quatre scénarios vérifiables

| | |
| --- | --- |
| Type | `[TEST] Tests` |
| User story | US-016 |
| Estimation | 3 h |
| Dépend de | TASK-098 |
| Créée le | 2026-12-26 |

## Description

Le thème se vérifie dans un vrai navigateur ou pas du tout : BrowserKit n'exécute
aucun JavaScript et ne rend aucun CSS. Panther est installé depuis `2ce88cc`.

Quatre scénarios sur cinq. Le cinquième — « le graphique garde son fond clair » — est
**invérifiable aujourd'hui : aucun graphique n'existe**. Il arrive avec `US-014` et
`US-017`. Ne pas écrire un test qui passe en l'absence de son objet : il prouverait le
contraire de ce qu'il affirme.

## Fichiers à créer ou modifier

- `tests/Panther/ThemeTest.php`

## Critères de validation

- [ ] Un test par scénario vérifiable, les quatre nommés
- [ ] Le test du thème par défaut force `prefers-color-scheme: dark` dans le navigateur
- [ ] Aucun test écrit pour le scénario des graphiques, et son report est documenté

## Scénarios d'acceptation couverts

Thème clair par défaut · Passage au thème sombre · Choix conservé · Préférence illisible
