# Options techniques

> Phase d'analyse — `/bear-workflow:plan --research`, track Enterprise.
> La pile est déjà arrêtée par `docs/05-architecture.md`. Ce document ne la
> rouvre pas : il recense les **sept décisions encore à rédiger avant de
> coder**, avec leur position de départ et ce qui reste à trancher.
> **Aucune décision n'est prise ici** : un ADR se rédige, il ne se devine pas.

## Pile déjà arrêtée

| Composant | Choix | À vérifier au démarrage |
| --- | --- | --- |
| Framework | Symfony 8.2 | Dernière version corrective |
| Langage | PHP 8.6 | Compatibilité de chaque dépendance ; repli sur 8.5 |
| Serveur | FrankenPHP avec Caddy | Extensions disponibles pour PHP 8.6 |
| API | API Platform 5 | Compatibilité avec PHP 8.6 |
| Base de données | PostgreSQL | Sert aussi aux files et au cache |
| Asynchrone | Messenger et Scheduler | Transport en base au départ |

Ces versions datent de décembre 2026 et sont à revérifier avant de figer
`composer.json`.

## Décisions à rédiger

| ADR | Question | Position de départ | Ce qui reste à établir |
| --- | --- | --- | --- |
| ADR-01 | Application unique ou plusieurs services ? | Application unique en modules | Rien ne contredit la position de départ au périmètre du prototype : 7 modules, une équipe, un déploiement de démonstration. À acter tel quel, avec la raison. |
| ADR-02 | Twig ou client JavaScript séparé ? | Twig, Stimulus et Live Components | Vérifier que les écrans de la maquette tiennent sans client séparé, en particulier le point hebdomadaire (PRJ-11, saisie préremplie) et les filtres du dashboard (DAS-05, totaux et graphiques qui suivent le filtre). |
| ADR-03 | Calculer à la lecture ou stocker les résultats ? | Calcul à la lecture ; seuls les statuts sont historisés | Mesurer sur le volume de référence (50 personnes, 100 projets, 5 ans) que le calcul à la lecture tient la cible de 2 secondes pour 95 % des requêtes. C'est la décision la plus exposée : ACC-10 impose un recalcul à chaque import ou saisie. |
| ADR-04 | Format commun des connecteurs ? | Le format CSV de `docs/03-donnees.md` | Vérifier que ce format permet le remplacement d'un import par un connecteur sans toucher aux calculs (opportunité O-01), et qu'il porte de quoi satisfaire INT-01 (correspondance d'identifiants) et INT-04 (rejouabilité). |
| ADR-05 | Où déployer la démonstration ? | Railway | Confirmer que FrankenPHP et PostgreSQL s'y déploient, et que seules des données fictives y sont chargées. |
| ADR-06 | Quelle bibliothèque de graphiques ? | **Ouvert** — à comparer | Voir la grille ci-dessous. C'est le seul ADR sans position de départ. |
| ADR-07 | Quel fournisseur d'IA ? | Un seul au départ, derrière une interface | Le choix du fournisseur importe moins que l'interface : IAG-08 exige un point d'accès unique, IAG-06 exige de pouvoir couper l'IA, IAG-05 exige un journal de coût et un plafond. Ces trois exigences se conçoivent avant de choisir. |

## ADR-06 : grille de comparaison

Les critères viennent de `docs/05` (barres empilées, nuage de points,
accessibilité, poids) et des exigences d'interface. Ils sont à remplir par
une comparaison réelle, non par une recherche documentaire.

| Critère | Exigence à satisfaire | Source |
| --- | --- | --- |
| Barres empilées | Présentes dans les maquettes de dashboard | `docs/05`, `design/maquettes/` |
| Nuage de points | Présent dans les maquettes de dashboard | `docs/05`, `design/maquettes/` |
| Accessibilité | Utilisable au clavier ; contraste d'au moins 3:1 avec le fond | DES-04, `CLAUDE.md` |
| Poids | Critère explicite de la spécification | `docs/05` |
| Thème | Rendu clair par défaut même en thème sombre, avec une option séparée pour les passer en sombre | DES-03 |
| Palette | Une palette définie par thème, pas la palette par défaut de la bibliothèque | DES-04 |
| Export et impression | Même rendu en clair quel que soit le thème de l'application | DES-05 |
| Licence | Dépendance publique, licence déclarée | `CLAUDE.md` règle 2 |

Deux contraintes pèsent plus que les autres sur ce choix et méritent d'être
testées avant de trancher : le rendu clair forcé en thème sombre (DES-03) et
l'export en clair (DES-05) ne sont pas des réglages courants, et toutes les
bibliothèques ne les permettent pas sans réécrire leur thème.

## Décisions déjà prises dans le dépôt

Hors ADR, deux choix ont été arrêtés et inscrits dans la spécification au
cours de la mise en place :

| Sujet | Décision | Raison |
| --- | --- | --- |
| Style de code | PER-CS 3.0 | La spécification ne nommait aucun standard. |
| Couverture de tests | 90 % des branches sur le code de calcul, 90 % des lignes ailleurs | La couverture de lignes ne dit rien sur des règles à seuils ; les branches ne sont produites que par Xdebug, d'où le partage. |
