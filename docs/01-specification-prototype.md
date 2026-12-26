# Spécification du prototype

L'application montre à un chef de projet et à son directeur quels projets dérivent, combien cela coûte et quelle décision est attendue.

## Ce que le prototype doit prouver

| Réf. | Question | Test | Signal positif |
| --- | --- | --- | --- |
| PT-04 | Le point hebdomadaire est-il rapide à remplir ? | Remplir deux fois le point d'un projet fictif | Moins de 10 minutes au second essai |
| PT-05 | L'accueil fait-il ressortir les bons sujets ? | Désigner les projets à traiter parmi les 12 | Les 3 projets rouges trouvés en moins d'une minute |
| PT-06 | La pile technique tient-elle ensemble ? | Déployer la démonstration | Tous les écrans passent par l'API, sans extension bloquante |
| PT-07 | L'IA fait-elle gagner du temps ? | Synthèse de 10 points hebdomadaires fictifs | Au moins 7 synthèses gardées avec des retouches mineures |
| PT-08 | Quel effort demande l'outil complet ? | Relever le temps passé et le coût par récit | Lot suivant estimé à partir de mesures |

PT-01 à PT-03 portent sur des données réelles (qualité de l'export de gestion, rapprochement entre outils, lecture de l'outil de staffing). Ils sont hors de ce dépôt et ne seront menés qu'après accord de l'organisation concernée.

Un essai mené par l'auteur seul ne suffit pas à conclure PT-04 et PT-05 : à refaire avec de vrais utilisateurs dès que possible.

## Utilisateurs

| Droit | Chef de projet | Directeur |
| --- | --- | --- |
| Projets visibles | Les siens | Tous |
| Marge d'un projet | Les siens | Tous |
| Coût journalier par profil | Non | Oui |
| Reste à faire | Lecture et saisie sur les siens | Lecture, ajustement tracé |
| Point hebdomadaire | Saisie sur les siens | Lecture |
| Notes | Lecture et écriture sur les siens | Lecture et écriture |
| Arbitrage | Demande | Réponse |
| Staffing | Équipes de ses projets | Toute l'entité |
| Finances de l'entité | Non | Oui |

Règles :

- Tout ce qui n'est pas explicitement autorisé est refusé.
- Les droits s'appliquent de la même façon à l'écran, dans l'API, dans les exports et dans les totaux.
- Un total qui permettrait de déduire le coût d'une seule personne est masqué.
- La connexion utilise des comptes locaux avec mot de passe. La connexion par un compte d'entreprise viendra plus tard.

## Écrans

| Écran | Profil | Maquette |
| --- | --- | --- |
| Accueil du chef de projet | Chef de projet | `accueil-chef-de-projet.html`, `accueil-chef-de-projet-sombre.html` |
| Accueil du directeur | Directeur | `accueil-directeur.html` |
| Dashboard Projets, qui contient la liste | Les deux, selon leurs droits | `dashboard-projets.html` |
| Fiche projet | Les deux | `fiche-projet.html`, `fiche-projet-sombre.html` |
| Point hebdomadaire | Chef de projet, lecture pour le directeur | `point-hebdomadaire.html` |

`dashboard-staffing.html` et `dashboard-finance.html` montrent la cible. **Ils ne sont pas développés dans le prototype.** L'accueil du directeur affiche néanmoins leur résumé. Ses liens « Analyser le staffing » et « Analyser la finance » restent visibles mais désactivés, avec la mention « Bientôt disponible ».

## Exigences

### Projets

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| PRJ-01 | Lister les projets avec, dans cet ordre : projet, chef de projet, santé, vendu, consommé, reste, atterrissage, dérive, atterrissage des huit dernières semaines, marge finale et prochain jalon | Un chef de projet ne voit que les siens ; tri par dérive par défaut. Colonnes et ordre repris du tableau « Les 12 projets actifs » de `dashboard-projets.html`, validée le 24/12/2026 |
| PRJ-02 | Afficher vendu, consommé, reste à faire et atterrissage, en jours | Valeurs égales à `resultats_attendus.json` |
| PRJ-03 | Saisir le reste à faire par lot | Chaque valeur est historisée avec auteur et date ; une valeur négative est refusée sans rien perdre ; deux saisies simultanées sur le même lot et la même date sont signalées, jamais écrasées en silence |
| PRJ-04 | Comparer marge vendue et marge à terminaison | Le détail du calcul s'ouvre depuis le chiffre |
| PRJ-05 | Suivre l'échéancier : à facturer, facturé, encaissé | Une échéance dépassée et non facturée déclenche une alerte |
| PRJ-08 | Afficher le staffing prévu à 8 semaines | Affectations fermes et provisoires distinguées, besoin visible |
| DAS-02 | Dashboard Projets : projets qui dérivent et leur coût | Santé, dérive par projet, marge selon la dérive, liste complète |
| DAS-05 | Filtrer le dashboard par santé, type, chef de projet et site | Totaux, graphiques et liste suivent le filtre |

### Suivi hebdomadaire

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| PRJ-11 | Préremplir le point avec les données importées et la semaine précédente | Moins de 10 minutes de saisie |
| PRJ-12 | Coter délais, périmètre et qualité, budget, relation client, avec tendance | Le statut global ne dépasse pas le pire axe sans justification ; un seuil critique franchi impose le rouge, même justifié |
| PRJ-13 | Indiquer la confiance dans le prochain jalon, de 1 à 5 | L'écart avec la semaine précédente est affiché |
| PRJ-16 | Tenir un fil de notes partagé | Note datée, attribuée, classée par type, recherchable |
| PRJ-17 | Demander un arbitrage, une décision ou une intervention | Cause, options et échéance obligatoires ; la demande reste ouverte jusqu'à la réponse |

### Accueils

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| ACC-01 | Ouvrir l'accueil du profil dès la connexion | Alertes visibles sans défilement à 1 440 px ; moins de 2 secondes |
| ACC-03 | Classer les alertes par gravité, puis par ancienneté | 5 au plus à l'écran, puis un lien vers la liste |
| ACC-04 | Expliquer chaque alerte | Règle, valeur, seuil et lien vers l'action |
| ACC-06 | Afficher une page utile quand rien n'est en alerte | Prochaines échéances et date du dernier contrôle |
| ACC-09 | Présenter au directeur chaque projet critique comme une décision à prendre | Chiffres, cause, options et échéance visibles sans ouvrir le projet ; un projet sous contrôle n'est pas détaillé |
| ACC-10 | Passer un projet en rouge dès qu'un seuil critique est franchi, même sans action du chef de projet | Statut recalculé à chaque import ou saisie ; mention « Aucune analyse du chef de projet » ; aucune saisie ne masque ce rouge |
| ACC-11 | Montrer l'activité des 4 semaines suivantes | Par semaine : ferme, provisoire, congés, sans mission, taux d'intercontrat ; aucun motif d'absence |
| ACC-12 | Afficher les chiffres clés de l'entité | Intercontrat, congés, besoins non couverts, CA produit, marge, carnet, facturation ; cible à côté quand elle existe |
| DAS-01 | Construire l'accueil à partir des mêmes calculs que les dashboards | Un chiffre affiché à deux endroits est identique |

### Imports et API

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| INT-01 | Relier les identifiants entre sources | Table de correspondance ; tout élément non relié est signalé |
| INT-02 | Indiquer la fraîcheur des données | Date du dernier import visible sur chaque écran |
| INT-04 | Rejouer un import sans créer de doublon | Deux imports identiques donnent le même résultat |
| INT-05 | Importer par fichier CSV | Formats de `docs/03-donnees.md` ; erreurs listées ligne par ligne |
| API-01 | Rendre par l'API toute action possible à l'écran | Un test échoue si une action n'a pas d'opération |
| API-02 | Partager règles et droits entre interface et API | Tests de droits exécutés sur les deux accès |
| API-03 | Documenter l'API | Contrat OpenAPI à jour à chaque livraison |

### Aide par l'IA

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| IA-01 | Proposer une synthèse du point hebdomadaire | Le chef de projet corrige et valide ; rien n'est publié sans lui |
| IAG-01 | N'afficher aucun chiffre venant du modèle | Valeurs insérées par l'application et testées |
| IAG-02 | Montrer les sources et signaler le texte proposé par l'IA | Mention visible au-dessus du texte |
| IAG-04 | Remplacer les noms de personnes et de clients par des codes avant l'envoi | Test automatique sur chaque requête, notes comprises |
| IAG-05 | Journaliser chaque appel avec son coût | Plafond mensuel ; au-delà, l'IA s'arrête, pas l'application |
| IAG-06 | Pouvoir couper l'IA | Recette complète avec l'IA désactivée |
| IAG-08 | Pouvoir changer de fournisseur | Un seul point d'accès aux modèles dans le code |

### Interface

| Réf. | Exigence | Critère d'acceptation |
| --- | --- | --- |
| DES-01 | Ouvrir en thème clair par défaut | Le réglage du système ne force pas le sombre |
| DES-02 | Choisir le thème | Choix conservé d'une session à l'autre |
| DES-03 | Afficher les graphiques en clair par défaut, même en thème sombre | Une option séparée les passe en sombre |
| DES-04 | Définir une palette de graphiques par thème | Contraste d'au moins 3:1 avec le fond |
| DES-05 | Exporter et imprimer en clair | Même rendu quel que soit le thème |

## Exclu du prototype

- Dashboards Staffing et Finance, budget, compétences et carrière.
- Avenants, suivi technique des dépôts de code, pouls d'équipe.
- Synchronisation automatique avec des outils tiers, e-mails, délégations.
- Accueils finance et administrateur. L'administration se limite aux comptes et aux imports.

## Décision de fin de prototype

| Résultat | Condition | Suite |
| --- | --- | --- |
| Poursuivre | PT-04 et PT-05 positifs | Présenter l'outil, puis tester les données réelles avec accord |
| Ajuster | Un des deux est partiel | Corriger, puis refaire le test |
| Arrêter | Un des deux reste négatif après correction | Étudier un outil du marché |
