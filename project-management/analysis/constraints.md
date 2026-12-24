# Contraintes

> Phase d'analyse — `/bear-workflow:plan --research`, track Enterprise.
> Toutes les contraintes ci-dessous sont extraites de `docs/01` à `docs/06`,
> de `CLAUDE.md` et des décisions prises dans le dépôt. Aucune n'est inventée.

## Techniques

| Réf. | Contrainte | Source |
| --- | --- | --- |
| CT-01 | PHP 8.6, avec repli sur 8.5 si une dépendance bloque. La compatibilité de chaque dépendance est à vérifier avant de figer `composer.json`. | `docs/05` |
| CT-02 | FrankenPHP avec Caddy : les extensions nécessaires doivent exister pour PHP 8.6. | `docs/05` |
| CT-03 | Les calculs sont du PHP pur, sans base de données ni framework, et s'exécutent en quelques millisecondes. | `docs/05` |
| CT-04 | Un module n'écrit jamais dans les tables d'un autre ; les dépendances se font par identifiant. | `docs/05` |
| CT-05 | Une règle de calcul existe à un seul endroit ; écrans, API et exports l'appellent. | `CLAUDE.md` |
| CT-06 | Pas d'abstraction « au cas où » : elle existe si deux implémentations existent ou si un test l'exige. | `docs/05` |
| CT-07 | Toute action possible à l'écran doit exister comme opération d'API ; un test échoue sinon. | API-01 |
| CT-08 | Contrat OpenAPI généré et vérifié en intégration continue, à jour à chaque livraison. | API-03, `docs/05` |
| CT-09 | Un seul point d'accès aux modèles d'IA dans le code, pour pouvoir changer de fournisseur. | IAG-08 |
| CT-10 | L'application doit rester utilisable avec l'IA désactivée, et la recette se fait aussi dans cet état. | IAG-06 |
| CT-11 | Une seule bibliothèque de graphiques, contraste d'au moins 3:1 avec le fond, palette par thème. | DES-04, `docs/05` |
| CT-12 | Graphiques en clair par défaut même en thème sombre ; exports et impressions toujours en clair. | DES-03, DES-05 |
| CT-13 | La couverture de branches n'est produite que par Xdebug (`pathCoverage="true"`) ; PCOV ne mesure que les lignes. D'où le partage branches / lignes. | `docs/05` |
| CT-15 | La couverture se collecte hors de FrankenPHP, par le SAPI CLI : la documentation officielle range pcov parmi les extensions non supportées, non thread-safe. | `docs/05`, documentation FrankenPHP |
| CT-16 | L'existence d'un Xdebug stable pour PHP 8.6 est à vérifier : seule une préversion était publiée au 8 septembre 2026. | `docs/05` |
| CT-14 | Style PER-CS 3.0, PHPStan au niveau maximal sans liste d'erreurs tolérées, contrôle des dépendances entre modules. | `docs/05` |

## Performance et volume

| Réf. | Contrainte | Source |
| --- | --- | --- |
| CP-01 | Affichage d'un écran : moins de 2 secondes pour 95 % des requêtes. | `docs/05` |
| CP-02 | Volume de référence : 50 personnes, 100 projets, 5 ans d'historique. | `docs/05` |
| CP-03 | Accueil ouvert dès la connexion, alertes visibles sans défilement à 1 440 px, moins de 2 secondes. | ACC-01 |
| CP-04 | Point hebdomadaire rempli en moins de 10 minutes au second essai. | PT-04, PRJ-11 |

## Protection des données

| Réf. | Contrainte | Source |
| --- | --- | --- |
| CD-01 | Les droits sont vérifiés côté serveur, à l'identique pour l'écran, l'API, les exports et les totaux. | `CLAUDE.md`, API-02 |
| CD-02 | Tout ce qui n'est pas explicitement autorisé est refusé. | `docs/01` |
| CD-03 | Un total qui permettrait de déduire le coût d'une seule personne est masqué. | `docs/01` |
| CD-04 | Aucun motif d'absence n'est affiché dans la vue d'activité. | ACC-11 |
| CD-05 | Les noms de personnes et de clients sont remplacés par des codes avant tout envoi à l'IA, notes comprises, avec un test automatique sur chaque requête. | IAG-04 |
| CD-06 | Aucun chiffre affiché ne vient du modèle d'IA : l'application calcule, l'IA rédige. | IAG-01, `CLAUDE.md` |
| CD-07 | Données fictives uniquement dans le dépôt : aucun nom réel, aucun export réel, aucun secret. | `CLAUDE.md` |
| CD-08 | Secrets hors du dépôt, analyse des dépendances à chaque livraison. | `docs/05` |
| CD-09 | Comptes locaux avec mot de passe ; la connexion par compte d'entreprise viendra plus tard. | `docs/01` |

## Périmètre et méthode

| Réf. | Contrainte | Source |
| --- | --- | --- |
| CO-01 | Prototype destiné à devenir la v0 : le périmètre est réduit, pas la qualité. | `CLAUDE.md` |
| CO-02 | Hors périmètre : dashboards Staffing et Finance, budget, compétences, carrière, avenants, suivi technique des dépôts, pouls d'équipe, synchronisations automatiques, e-mails, délégations, accueils finance et administrateur. | `docs/01` |
| CO-03 | Rien hors périmètre : une idée utile va dans `docs/06-cible.md`. | `CLAUDE.md` |
| CO-04 | Une évolution modifie d'abord la spécification, puis le code. | `CLAUDE.md` |
| CO-05 | En cas de contradiction, la spécification l'emporte sur la maquette ; la contradiction se signale au lieu d'être tranchée en silence. | `CLAUDE.md` |
| CO-06 | Les tests des règles de calcul s'écrivent avant le code, contre `data/resultats_attendus.json`. | `CLAUDE.md` |
| CO-07 | Aucun code copié d'un autre projet, sauf dépendance publique déclarée avec sa licence. | `CLAUDE.md` |

## Ressources

| Réf. | Contrainte | Source |
| --- | --- | --- |
| CR-01 | Une seule équipe, et un essai mené par l'auteur seul ne suffit pas à conclure PT-04 et PT-05 : à refaire avec de vrais utilisateurs. | `docs/01` |
| CR-02 | PT-01 à PT-03 portent sur des données réelles : hors de ce dépôt, et menés seulement après accord de l'organisation concernée. | `docs/01` |
| CR-03 | Plafond mensuel sur le coût de l'IA ; au-delà, l'IA s'arrête, pas l'application. | IAG-05 |
| CR-04 | Démonstration déployée sur Railway ou équivalent, avec des données fictives seulement. | `docs/05`, ADR-05 |
