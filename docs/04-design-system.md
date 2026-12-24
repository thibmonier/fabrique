# Design system

L'interface est un outil de gestion : navigation latérale sombre, barre supérieure, cartes et tableaux denses. Les valeurs sont dans `design/theme.css` ; aucune couleur n'est écrite en dur dans un composant.

Les couleurs actuelles viennent des maquettes validées. Elles doivent pouvoir changer en modifiant seulement le fichier de thème.

## Principes

- Un écran répond à une question principale, visible sans défilement à 1 440 px de large.
- Le titre d'une carte ou d'un graphique énonce le constat : « Trois projets dépassent leur budget de plus de 10 % ».
- Un indicateur affiche sa valeur, sa référence et, si utile, sa tendance.
- Un grand graphique est réservé à une évolution, une comparaison ou une répartition.
- La couleur d'accent sert à l'action principale et à la sélection. Elle ne signale jamais une alerte.
- La couleur n'est jamais le seul signal.

## Statuts

| Statut | Libellé | Forme | Usage |
| --- | --- | --- | --- |
| Rouge | Critique | Losange | Seuil critique franchi |
| Orange | À surveiller | Triangle | Seuil d'attention franchi |
| Vert | Sous contrôle | Rond | Aucun seuil franchi |

## Typographie et espacements

| Élément | Valeur |
| --- | --- |
| Police | Plus Jakarta Sans, graisses 400, 500, 600, 700 (licence OFL, à héberger avec l'application) |
| Titre de page | 26 px, 700 |
| Titre de carte | 16 px, 700 |
| Valeur d'indicateur | 28 px, 700 |
| Texte courant | 14 px |
| Texte secondaire | 12,5 px |
| Écart entre cartes | 18 px |
| Marge intérieure d'une carte | 20 px |
| Rayon des cartes, des boutons | 12 px, 8 px |
| Hauteur minimale d'une zone cliquable | 44 px |

## Composants à construire

| Composant | Variantes |
| --- | --- |
| Pastille de statut | Critique, à surveiller, sous contrôle, neutre |
| Carte d'indicateur | Avec ou sans tendance, avec ou sans statut |
| Tableau | Tri, ligne cliquable, défilement horizontal, état vide |
| Mini-courbe | Avec ligne de référence |
| Barres horizontales, barres empilées, courbe, nuage de points | Thème clair et sombre |
| Bouton | Principal, secondaire, désactivé |
| Champs | Texte, nombre, choix, zone de texte, choix segmenté |
| Bloc de décision | Arbitrage, intervention, décision, analyse manquante |
| Message | Succès, erreur, données anciennes |

## Graphiques

- Une seule échelle verticale par graphique.
- Libellé direct quand il y a la place, légende sinon.
- Valeur exacte au survol et au clavier.
- Tableau des données accessible depuis chaque graphique.
- Dans le thème sombre, les graphiques gardent leur fond clair par défaut (DES-03).

## Accessibilité

Niveau visé : WCAG 2.2 AA. Points à contrôler sur chaque écran : navigation au clavier, focus visible, contraste du texte à 4,5:1, libellé de chaque champ, tableaux avec en-têtes, respect de la réduction des animations.

## Adaptation

Le poste de travail est prioritaire. Le point hebdomadaire et les notes doivent aussi être utilisables à 390 px de large.

## Limites des maquettes

- Ce sont des pages statiques : les filtres et formulaires ne font rien.
- Dans les maquettes, l'entrée « Projets » du chef de projet ouvre la version du directeur. L'application doit la limiter à ses projets.
- Le thème sombre n'est dessiné que pour deux écrans. Les autres suivent `theme.css`.
- Les maquettes chargent la police depuis Google Fonts ; l'application l'hébergera elle-même.
