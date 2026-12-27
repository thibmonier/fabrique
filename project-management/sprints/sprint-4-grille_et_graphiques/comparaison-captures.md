# TASK-108 — Comparaison par capture, clair et sombre

> Date : 26/12/2026 · Story : US-035 · Six écrans, douze captures, fenêtre 1440 × 1000.
>
> La définition de terminé du sprint exige une comparaison **par capture**, pas par lecture
> de code : c'est ce qui a manqué pendant trois sprints. Les captures sont dans
> `var/captures-s4/`, hors dépôt.

## Méthode

Un test Panther jetable s'est connecté en chef de projet, a parcouru les six écrans, a
basculé le thème par `data-theme` et a pris une capture à chaque fois. Le test a été
supprimé après usage : il produit des fichiers, il ne prouve rien de façon durable. Ce que
la suite vérifie en continu, ce sont `LayoutCompositionTest` (géométrie) et
`PageHeadlineTest` (titres).

**Une erreur à consigner** : la première série de captures montrait les pages **sans aucune
feuille de style**. J'avais modifié `app.css` sans relancer `asset-map:compile`, donc le
navigateur demandait un hachage périmé. Troisième fois dans ce projet. Les captures
retenues sont celles de la seconde série.

## Écran par écran

| Écran | Thème clair | Thème sombre | Verdict |
| --- | --- | --- | --- |
| Fiche projet | Quatre cartes sur une rangée pleine, chacune à la hauteur de son contenu | Idem, surfaces sombres | **Conforme** à `fiche-projet.html` (24/12/2026) |
| Liste des projets | « 3 alertes sur vos 4 projets », carte « Mes projets (4) » | Idem | **Conforme** pour le titre ; colonnes toujours à cinq (écart L3 ouvert) |
| Échéancier | « 1 échéance en retard », trois chiffres sur une rangée sans trou | Idem | **Conforme** pour la composition |
| Staffing | « Il manque 30 j de staffing sur 8 semaines » | Idem | **Conforme** : 4+4+2+4+2+4+4+6 = 30, le chiffre du titre est celui du tableau |
| Accueil | Titre inchangé, pas de région d'alertes | Idem | **Non traité** : US-023 construit cet écran |
| Imports | `.kpis` hérite de la grille | Idem | **Conforme** pour la composition |

## Ce que les captures prouvent

**La rangée d'indicateurs tient sur une ligne** et aucune carte ne porte de vide sous son
contenu. C'est le défaut mesuré à 27 % le 26/12/2026 ; il est clos.

**Le chiffre d'un titre est celui du tableau qu'il surmonte.** Sur le staffing, la somme
des huit semaines affichées vaut exactement les 30 jours annoncés. Sur la liste, les trois
pastilles non vertes valent les trois alertes annoncées.

**La nuance des titres tient dans les deux sens** : le titre de page énonce un constat, le
titre de la carte posée sur le tableau reste « Mes projets (4) ».

**Les deux thèmes donnent la même composition.** Aucune règle de grille ne dépend du thème.

## Écarts relevés, aucun corrigé en silence

| # | Écran | Écart | Rangement |
| --- | --- | --- | --- |
| C-01 | Fiche projet | La marge vendue occupe seule une seconde rangée ; la maquette validée la place dans une carte « Calcul de la marge » plus bas | **Accepter**, daté 26/12/2026 : la carte de calcul relève de R4, hors US-035 |
| C-02 | Échéancier | Les trois chiffres sont du texte, pas des cartes bordées comme sur la maquette | **Corriger** en US-012, qui reprend cet écran |
| C-03 | Fiche projet | « Statut : critique depuis le 05/03/2031 » : la date vient de l'historique écrit sous la date de référence par défaut de la suite (2031) | **Accepter** : artefact du jeu d'essai, pas un défaut d'écran |
| C-04 | Accueil | Toujours un titre, une phrase et un tableau, sans alertes ni indicateurs | **Corriger** en US-023, déjà au sprint |
| C-05 | Tous | Aucun graphique nulle part | **Corriger** en US-036, déjà au sprint |

## Ce que la comparaison n'a pas vérifié

Un seul compte, chef de projet : ni directeur, ni profil sans droit d'import. Une seule
largeur, 1440 px : la bascule à une colonne est vérifiée par `LayoutCompositionTest` à
390 px, pas par capture. Aucun contraste mesuré ici — c'est le rôle des tests d'écran
existants. Aucune comparaison pixel à pixel : la lecture est humaine, écran contre
maquette.
