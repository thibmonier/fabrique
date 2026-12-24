# ADR-09 — CSS natif plutôt qu'un framework CSS

- **Statut** : accepté pour le prototype ; la comparaison reste ouverte pour la v0
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, `docs/04-design-system.md`, `design/theme.css`, ADR-02

## Contexte

La question posée est celle de la facilité d'intégration du design : faut-il
adopter une bibliothèque CSS, en conciliant facilité d'intégration, rapidité,
stabilité, maintenabilité et fidélité aux maquettes ?

**Un fait tranche l'essentiel de la question : les maquettes validées
n'utilisent aucun framework CSS.** `design/theme.css` est du CSS natif à
variables, et son en-tête énonce son principe : « Changer d'identité visuelle =
modifier ce seul fichier. » Les dix maquettes de `design/maquettes/` ne chargent
qu'une police externe.

## Décision

**Pas de framework CSS pour le prototype.** Les écrans réutilisent
`design/theme.css` tel quel, et les composants de `docs/04-design-system.md` sont
construits en **Twig Components** (Symfony UX), dans la ligne d'ADR-02.

| Critère demandé | Ce que donne le CSS natif ici |
| --- | --- |
| Facilité d'intégration | Maximale : les maquettes sont déjà écrites ainsi. Le CSS se reprend, il ne se retranscrit pas |
| Rapidité | Aucune étape de compilation CSS, aucun poids de bibliothèque non utilisée |
| Stabilité | Les variables CSS et les sélecteurs natifs n'ont pas de version à suivre |
| Maintenabilité | Un seul fichier d'identité visuelle, comme le pose `theme.css` |
| Fidélité aux maquettes | Totale par construction : c'est le même CSS |

## Pourquoi un framework coûterait plus qu'il ne rapporterait, maintenant

| Framework | Ce qu'il impliquerait ici |
| --- | --- |
| Utilitaire (Tailwind et semblables) | Les classes utilitaires dispersent l'identité visuelle dans les gabarits. Cela contredit frontalement le principe de `theme.css`, et obligerait à **recouper les dix maquettes validées** |
| À composants (Bootstrap, Bulma) | Impose son propre vocabulaire visuel. Obtenir le rendu des maquettes reviendrait à le surcharger partout, soit plus de CSS, pas moins |
| À jetons (Pico, Open Props) | C'est précisément ce que `theme.css` fait déjà, sans dépendance |

Le `CLAUDE.md` du projet impose que chaque écran soit conforme à sa maquette, en
thème clair et sombre. Adopter un framework aujourd'hui signifierait
réimplémenter des maquettes déjà validées — du travail dont le résultat attendu
est, au mieux, l'existant.

## Ce qui reste ouvert pour la v0

La question mérite d'être reprise quand le nombre d'écrans aura dépassé celui
des maquettes, et que la cohérence ne tiendra plus par simple relecture. À
comparer alors, sur les cinq critères ci-dessus, avec un sixième : la
coexistence avec `theme.css` plutôt que son remplacement.

**Symfony UX Toolkit** est à examiner en premier dans cette reprise : il figure
dans la liste des paquets Symfony UX, donc dans l'orientation « composants
Symfony en priorité », et c'est le seul candidat qui ne vienne pas avec son
propre vocabulaire visuel.

## Un point annexe, à traiter dans le lot 1

Les maquettes chargent la police **Plus Jakarta Sans depuis Google Fonts**. Pour
l'application, elle est à **héberger dans le projet** : cela supprime une requête
vers un tiers à chaque page, rend la démonstration utilisable hors ligne, et
évite d'exposer les adresses IP des utilisateurs à un service tiers. Le rendu est
identique.

## Conséquences

- `design/theme.css` devient le fichier d'identité visuelle de l'application, pas seulement des maquettes.
- Les composants de `docs/04` sont des Twig Components réutilisables : pastille de statut, carte d'indicateur, tableau, bloc de décision, message.
- US-016 et US-017 vérifient les thèmes clair et sombre et la palette des graphiques sur cette base.
- Aucune dépendance CSS n'entre dans `composer.json` ni dans un `package.json`.
