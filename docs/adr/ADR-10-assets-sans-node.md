# ADR-10 — Les assets passent par AssetMapper, sans Node

| | |
| --- | --- |
| Statut | Accepté |
| Date | 2026-12-24 |
| Décide | Comment le CSS, le JavaScript et les icônes arrivent au navigateur |

## Contexte

Le prototype servait son CSS et son JavaScript depuis `public/`, à la main : une
feuille de style par section, un script de thème chargé par balise, et des icônes
dessinées à la main dans un gabarit Twig. Trois conséquences :

- les tracés d'icônes écrits à la main n'avaient ni la qualité ni la lisibilité d'un
  jeu entretenu — l'un d'eux représentait un symbole monétaire inversé ;
- aucun versionnement des fichiers, donc aucune mise en cache longue possible ;
- ADR-02 annonce Stimulus, mais rien ne l'installait.

## Décision

**AssetMapper**, le dispositif d'assets de Symfony, sans Node ni étape de
construction, avec **StimulusBundle** pour le comportement et **Symfony UX Icons**
pour les icônes.

| Raison | |
| --- | --- |
| Cohérence avec ADR-02 | Stimulus est enfin présent : le choix de thème est un contrôleur, pas un script global |
| Aucune chaîne Node | Rien à installer hors de Composer, donc rien de plus à maintenir ni à auditer |
| Icônes d'une bibliothèque | `ux:icons:import` dépose les SVG Lucide dans `assets/icons/`, versionnés avec le code |
| Source unique du design | `design/` est un chemin d'assets : `theme.css` est servi là où il vit, jamais recopié |

## Conséquences

Deux ajustements ont été nécessaires, tous deux au profit de la sécurité :

- l'importmap qu'AssetMapper écrit est un script en ligne, que la CSP de la règle 11
  bloquait. Un **nonce par requête** l'autorise sans ouvrir la porte à tout script en
  ligne, ce que `'unsafe-inline'` aurait fait ;
- le polyfill d'import maps charge un script `data:`, également interdit. Il est
  désactivé : les navigateurs visés gèrent les import maps nativement.

Les feuilles de style sont liées par `asset()` plutôt qu'importées depuis le
JavaScript, car un import CSS depuis un module place des entrées `data:` dans
l'importmap, que la même politique refuse.

## Licence

Le jeu d'icônes Lucide est sous licence ISC. Les fichiers importés dans
`assets/icons/lucide/` en proviennent ; aucune modification n'y est apportée.

## Alternatives écartées

| Option | Pourquoi non |
| --- | --- |
| Webpack Encore | Impose Node et une étape de construction, pour un prototype qui n'en a pas besoin |
| Icônes dessinées à la main | Déjà essayé : qualité et signification insuffisantes |
| `'unsafe-inline'` dans la CSP | Autoriserait tout script en ligne pour n'en autoriser qu'un |
