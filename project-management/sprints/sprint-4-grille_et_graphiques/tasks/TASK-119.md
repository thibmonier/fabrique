# TASK-119 — La région Alertes de l'accueil

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-023 |
| Estimation | 4 h |
| Dépend de | TASK-118 |
| Créée le | 2026-12-26 |

## Description

Conforme à `accueil-chef-de-projet.html`, validée le 24/12/2026 : pastille de gravité,
projet, phrase de constat, seuil en sous-ligne, et un lien d'action à droite (« Revoir le
reste à faire », « Voir l'échéancier », « Voir le projet »).

## Fichiers à créer ou modifier

- `templates/acces/accueil_chef.html.twig`

## Critères de validation

- [ ] Comparée à la maquette par capture, en clair et en sombre
- [ ] La gravité se lit sans la couleur seule
- [ ] Chaque lien d'action mène à l'écran qui permet d'agir
- [ ] L'état sans aucune alerte est traité et le dit

## Scénarios d'acceptation couverts

Lecture en moins de deux minutes · Accès direct à l'action · Classement par gravité · Deux colonnes inégales
