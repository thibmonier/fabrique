# Données

## Objets du prototype

| Module | Objets |
| --- | --- |
| Projet | Client, projet, lot, jalon, échéance, reste à faire |
| Suivi | Point hebdomadaire, cotation, note, demande d'arbitrage, réponse |
| Temps et staffing | Collaborateur, profil, temps, affectation, besoin, absence |
| Finance | Coût journalier par profil, CA mensuel |
| Intégration | Source, import, correspondance d'identifiants, anomalie |
| Pilotage | Seuil, statut calculé, alerte |
| Accès | Utilisateur, rôle, journal |

Le statut calculé est historisé à chaque changement, avec le critère qui l'a déclenché. Sans cet historique, la question « depuis quand ce projet est-il rouge ? » n'a pas de réponse.

## Fichiers d'import

Format commun : CSV, UTF-8, séparateur `;`, décimales avec un point, dates `AAAA-MM-JJ`, première ligne d'en-têtes. Une semaine est désignée par la date de son lundi.

| Fichier | Une ligne représente | Clé d'unicité |
| --- | --- | --- |
| `collaborateurs.csv` | Une personne | `id` |
| `couts_profils.csv` | Un coût par profil et date d'effet | `profil`, `valable_a_partir_du` |
| `projets.csv` | Un projet | `id` |
| `temps.csv` | Les jours d'une personne sur un projet, une semaine | `id` |
| `reste_a_faire.csv` | Une saisie par lot et par date | `projet_id`, `lot`, `date_saisie` |
| `affectations.csv` | Les jours prévus d'une personne sur un projet, une semaine | `collaborateur_id`, `projet_id`, `semaine_du`, `statut` |
| `besoins.csv` | Les jours nécessaires par projet, semaine et profil | `projet_id`, `semaine_du`, `profil` |
| `absences.csv` | Les jours d'absence d'une personne, une semaine | `collaborateur_id`, `semaine_du` |
| `echeances.csv` | Une échéance de facturation | `projet_id`, `libelle`, `date_prevue` |
| `points_hebdomadaires.csv` | Un point publié | `projet_id`, `semaine` |
| `arbitrages.csv` | Une demande ouverte | `projet_id`, `demande_le`, `type` |
| `notes.csv` | Une note | Aucune : import initial seulement |
| `ca_mensuel.csv` | Le CA produit d'un mois clos | `mois` |

## Règles d'import

- Une ligne déjà connue est mise à jour, jamais dupliquée.
- Une ligne en erreur est rejetée et listée ; les autres lignes sont importées.
- Un identifiant inconnu crée une anomalie, pas un nouvel objet.
- Un import ne supprime rien. Une ligne absente du nouveau fichier est signalée.
- Chaque import garde sa date, son auteur, son nombre de lignes et ses rejets.

## Jeu fictif

Les fichiers décrivent 12 projets, 28 personnes et 26 semaines de temps, du 20 juillet 2026 au 17 janvier 2027. Le staffing couvre 8 semaines à partir du 18 janvier 2027.

`resultats_attendus.json` contient les valeurs à retrouver par projet, pour le portefeuille, le staffing et la facturation. Il a été recalculé à partir des CSV, séparément de leur génération.

| Repère | Valeur |
| --- | --- |
| Projets rouges, orange, verts | 3, 3, 6 |
| Atterrissage total | 3 354 jours pour 3 220 vendus |
| Marge vendue, à terminaison | 34,3 %, 31,6 % |
| Marge perdue sur les projets rouges | 44 280 € |
| Intercontrat des semaines 4 à 7 | 7,7 %, 11,5 %, 12,5 %, 18,2 % |
| Besoins non couverts, semaines 4 à 7 | 16 jours |

Limites du jeu :

- Les accents, montants et dates sont propres. Un export réel ne le sera pas : c'est le rôle des cas limites.
- Le taux d'activité (79 %) et les temps manquants de l'accueil du chef de projet sont illustratifs. Aucun fichier ne permet de les recalculer ; ne pas les développer dans le prototype.
- Le nombre de notes sans réponse et la liste des actions échues sont aussi illustratifs.
- Les 9 points hebdomadaires de la semaine 2 laissent 3 projets sans point : P006, P007 et P011.

## Index

Les index suivent les lectures réelles, pas les clés étrangères par principe.

| Table | Index | Lecture servie |
| --- | --- | --- |
| `temps` | `(projet_id, semaine_du)` | Le temps consommé d'un projet jusqu'à une date, lu par le calcul comme par le coût |

Chaque lecture de `temps` filtre sur `projet_id` : la fiche projet, le portefeuille et
le coût par profil. C'est le premier point de rupture connu de l'architecture de
lecture d'ADR-03, qui calcule à chaque affichage au lieu de stocker des agrégats.

Un index ne se pose pas sans mesure. Au volume de référence d'ADR-03 — 50 personnes,
100 projets, 5 ans, soit 26 000 lignes — son effet se lit dans
`tests/Performance/ReadTimeMeasurementTest.php`. Sur le jeu fictif, qui tient en
quelques centaines de lignes, PostgreSQL balaie la table et n'utilise aucun index :
c'est son choix correct, pas un défaut.

## Cas limites

| Fichier | Contenu | Résultat attendu |
| --- | --- | --- |
| `cas-limites/projets.csv` | 6 projets, L001 à L006 | Voir `attendus.csv` |
| `cas-limites/temps.csv` | Temps, dont un doublon exact et un projet inconnu | Doublon ignoré, projet inconnu en anomalie |
| `cas-limites/reste_a_faire.csv` | Saisies récentes, anciennes ou absentes | Statuts selon l'ancienneté |
| `cas-limites/attendus.csv` | Statut et motif par projet | À reproduire à l'identique |
