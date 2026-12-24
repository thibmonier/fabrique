# Design system

L'interface est un outil de gestion : navigation latérale sombre, barre supérieure, cartes et tableaux denses. Les valeurs sont dans `design/theme.css` ; aucune couleur n'est écrite en dur dans un composant.

Les couleurs actuelles viennent des maquettes validées. Elles doivent pouvoir changer en modifiant seulement le fichier de thème.

## Cadre commun

Tous les écrans connectés partagent une coquille unique. Un écran qui la redéfinit
dérive de la maquette au premier changement : le cadre se décrit ici, et les gabarits
en héritent.

| Zone | Contenu |
| --- | --- |
| Navigation latérale | Nom du produit, puis les entrées autorisées, **chacune précédée d'une icône** décorative (`aria-hidden`) prise dans le jeu Lucide par Symfony UX Icons — jamais un tracé écrit à la main, qui n'aurait ni la qualité ni la lisibilité d'un jeu entretenu. Une entrée que le profil ne peut pas utiliser est absente, jamais désactivée. |
| Barre supérieure, à gauche | Champ de recherche d'un projet ou d'un client, qui filtre le portefeuille déjà restreint aux droits de la personne. |
| Barre supérieure, au centre | Rappel de l'origine des données : « Données fictives », suivi de la date de référence du jeu, celle que l'application considère comme aujourd'hui. |
| Barre supérieure, à droite | Bascule clair / sombre, puis la personne connectée : **avatar à initiales, nom, profil**. |
| Contenu | Un titre de page unique, et un fil d'Ariane dès qu'un écran est atteint depuis un autre. |

## Chiffres et couleur

Un chiffre porte la couleur de ce qu'il signifie, jamais de sa seule apparence.

| Cas | Traitement |
| --- | --- |
| Seuil franchi (`docs/02`) | La couleur du statut atteint, avec sa forme et son libellé. |
| Perte : marge négative, résultat négatif | `--color-critical`, le signe restant écrit. |
| Écart favorable, même négatif | Aucune couleur d'alerte. |
| Valeur non calculable | Pas de couleur de statut : un motif et la correction à faire. |

**Un signe ne dit pas si la nouvelle est bonne.** Une dérive de −8 % signifie que le
projet consomme moins qu'il n'a vendu : la peindre en rouge dirait l'inverse de ce
qu'elle vaut. C'est le sens du chiffre qui décide de sa couleur, jamais son signe.

Une valeur neutre ne reçoit aucune couleur. Colorer tous les chiffres revient à n'en
signaler aucun, et la couleur n'est jamais le seul signal : elle accompagne un
libellé ou une forme.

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

La police est **Plus Jakarta Sans**, celle des maquettes, hébergée par le projet
dans `assets/fonts/` et jamais chargée depuis un tiers : une requête extérieure de
moins, une démonstration utilisable hors ligne, et aucune adresse d'utilisateur
remise à un service tiers. Fichier variable, licence SIL Open Font 1.1, dont le
texte accompagne le fichier.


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
