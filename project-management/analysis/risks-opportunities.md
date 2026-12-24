# Risques et opportunités

> Phase d'analyse — `/bear-workflow:plan --research`, track Enterprise.
> Les causes et les parades viennent des `docs/`. **Les colonnes Impact et
> Probabilité sont un jugement, pas une mesure** : à relire et corriger.

## Risques

| Réf. | Risque | Impact | Prob. | Parade | Source |
| --- | --- | --- | --- | --- | --- |
| R-01 | PT-04 et PT-05 conclus par l'auteur seul : le prototype est déclaré concluant sans l'avoir été. La décision de fin de prototype repose sur ces deux tests. | Élevé | Élevée | Refaire les deux tests avec de vrais utilisateurs dès que possible, comme la spécification l'exige déjà. Ne pas acter « Poursuivre » avant. | `docs/01` |
| R-02 | Une dépendance ne supporte pas PHP 8.6 et bloque l'installation. | Moyen | Moyenne | Repli prévu sur PHP 8.5. Vérifier la compatibilité de chaque dépendance avant de figer `composer.json`. | `docs/05`, CT-01 |
| R-03 | Une extension nécessaire manque pour PHP 8.6 sous FrankenPHP. | Moyen | Moyenne | Vérifier les extensions disponibles au démarrage, avant d'écrire du code qui en dépend. | `docs/05`, CT-02 |
| R-04 | Un chiffre diverge entre l'accueil et un dashboard, et la confiance dans l'outil tombe. | Élevé | Moyenne | DAS-01 impose les mêmes calculs partout, et une règle de calcul n'existe qu'à un seul endroit. Un test compare les deux accès. | DAS-01, CT-05 |
| R-05 | Un nom de personne ou de client part vers le fournisseur d'IA. | Élevé | Faible | Remplacement par des codes avant l'envoi, notes comprises, avec un test automatique sur chaque requête. | IAG-04, CD-05 |
| R-06 | Le coût de l'IA dérape. | Moyen | Moyenne | Journal de chaque appel avec son coût, plafond mensuel ; au-delà, l'IA s'arrête et l'application continue. | IAG-05, CR-03 |
| R-07 | Un chiffre présenté à l'utilisateur provient en réalité du modèle. | Élevé | Faible | IAG-01 : valeurs insérées par l'application et testées. L'IA rédige, elle ne calcule pas. | IAG-01, CD-06 |
| R-08 | Un import rejoué crée des doublons et fausse les totaux. | Élevé | Moyenne | INT-04 : deux imports identiques donnent le même résultat. À tester avant de brancher le second import. | INT-04 |
| R-09 | Des éléments ne se relient pas entre sources et disparaissent silencieusement des totaux. | Élevé | Moyenne | INT-01 : table de correspondance, et tout élément non relié est signalé. | INT-01 |
| R-10 | Un projet reste vert alors qu'un seuil critique est franchi, parce que le chef de projet n'a rien saisi. | Élevé | Moyenne | ACC-10 : statut recalculé à chaque import ou saisie, mention « Aucune analyse du chef de projet », et aucune saisie ne masque ce rouge. | ACC-10 |
| R-11 | La bibliothèque de graphiques retenue ne tient pas les contraintes de thème et d'accessibilité, et il faut la remplacer après coup. | Moyen | Moyenne | ADR-06 à rédiger avant de coder, sur des critères déjà fixés : barres empilées, nuage de points, accessibilité, poids. | ADR-06, CT-11 |
| R-12 | Un droit est correct à l'écran mais permissif dans l'API ou dans un export. | Élevé | Moyenne | Droits vérifiés côté serveur à l'identique, et tests de droits exécutés sur les deux accès. | API-02, CD-01 |
| R-13 | Un total laisse déduire le coût d'une seule personne. | Élevé | Faible | Masquage exigé par la spécification ; à couvrir par un test de droits, pas seulement par une règle d'affichage. | CD-03 |
| R-14 | Les tests sur données réelles (PT-01 à PT-03) n'obtiennent jamais l'accord de l'organisation, et la qualité des exports reste inconnue. | Moyen | Moyenne | Ces tests sont déjà hors dépôt et conditionnés à un accord. Ne pas faire dépendre la décision de fin de prototype de leur résultat. | CR-02 |
| R-16 | Aucun Xdebug stable n'existe pour PHP 8.6 au moment de coder, et la couverture de branches devient impossible. | Moyen | Moyenne | Vérifier au démarrage. À défaut, se rabattre sur la couverture de lignes et compenser par des tests de cas limites exhaustifs, déjà exigés par `docs/02`. | CT-16 |
| R-17 | La couverture est installée dans l'image FrankenPHP et provoque des plantages. | Moyen | Moyenne | pcov est non thread-safe et non supporté par FrankenPHP : collecter la couverture hors du serveur, par le SAPI CLI. | CT-15 |
| R-15 | La couverture de branches sous Xdebug ralentit l'intégration continue au point qu'on la désactive. | Faible | Moyenne | Partage déjà décidé : branches sur le code de calcul, qui est du PHP pur et rapide, lignes ailleurs avec PCOV. | CT-13 |

## Opportunités

| Réf. | Opportunité | Ce que la v0 doit déjà permettre | Source |
| --- | --- | --- | --- |
| O-01 | Remplacer un import par fichier par un connecteur, sans toucher aux calculs. | Format commun des connecteurs figé par ADR-04 ; les calculs ne connaissent pas la source. | `docs/06` lot 1 |
| O-02 | Ouvrir les dashboards Staffing et Finance, déjà maquettés. | Distinguer dès maintenant charge ferme, provisoire et pondérée. | `docs/06` lot 2 |
| O-03 | Facturation, mois clos, budget de l'année suivante. | Pouvoir figer un résultat à une date. | `docs/06` lot 3 |
| O-04 | Compétences, formation, recrutement. | Isoler les données sensibles dans un module aux droits séparés. | `docs/06` lot 4 |
| O-05 | Les écrans Staffing et Finance sont déjà maquettés : la cible est lisible sans travail de conception supplémentaire. | L'accueil du directeur affiche déjà leur résumé, liens désactivés. | `docs/01`, `docs/06` |

## Ce que cette analyse ne couvre pas

- **Aucune étude de marché ni de concurrents.** `docs/01` place « Étudier un outil du marché » dans la seule branche *Arrêter* de la décision de fin de prototype : elle n'a lieu d'être que si PT-04 ou PT-05 reste négatif après correction. La mener maintenant serait hors périmètre, et nommer des produits réels heurterait la règle de données fictives.
- **Aucune estimation chiffrée d'effort ou de coût.** PT-08 prévoit de relever le temps passé et le coût par récit : ce sont des mesures à produire pendant l'implémentation, pas des prévisions à écrire ici.
