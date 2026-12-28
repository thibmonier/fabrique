# TASK-164 — L'accueil sans alerte affiche le contenu utile

| | |
| --- | --- |
| Type | `[FE-WEB] Frontend` |
| User story | US-024 |
| Estimation | 2 h |
| Dépend de | TASK-163 |
| Créée le | 2026-12-27 |

## Description

L'écran applique le repli décrit par `docs/04` : jamais un cadre vide, toujours les prochains
jalons et les échéances. La maquette de référence est `accueil-chef-de-projet.html`, en clair et en
sombre, comme l'exige la règle « maquette avant code ».

La bascule quand la dernière alerte est résolue se fait sans rechargement complet : le composant
Live est déjà en place depuis le sprint 4.

L'écran du directeur est concerné lui aussi : son scénario demande que les chiffres clés de
l'entité restent affichés quand aucune décision n'est à prendre. Deux rôles, donc deux écrans, pour
trois points — l'estimation est serrée et sera revue si elle ne tient pas.

## Fichiers à créer ou modifier

- `templates/acces/accueil_chef.html.twig`
- `templates/acces/accueil_directeur.html.twig`
- `templates/components/`

## Critères de validation

- [ ] Aucun espace vide n'est présenté quand il n'y a pas d'alerte
- [ ] Les prochains jalons et les échéances sont affichés
- [ ] La composition suit `accueil-chef-de-projet.html`, clair et sombre
- [ ] `asset-map:compile` relancé si un actif change
- [ ] L'accueil du directeur garde ses chiffres clés quand aucune décision n'est à prendre
- [ ] Les deux états vides portent leur raison, en français

## Scénarios d'acceptation couverts

Aucun projet ne dérive ; Accueil du directeur sans décision ; Aucun jalon ni échéance à venir ; Aucun projet du tout
