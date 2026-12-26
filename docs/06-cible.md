# Cible après la v0

Ce document évite les impasses techniques. **Rien de ce qui suit n'est à développer dans le prototype.**

| Lot | Contenu | Ce que la v0 doit déjà permettre |
| --- | --- | --- |
| 1 | Suivi de projet complet : avenants, arbitrages, suivi technique, synchronisations automatiques | Remplacer un import par fichier par un connecteur sans toucher aux calculs |
| 2 | Dashboards Staffing et Finance, affaires en vente pondérées, scénarios | Distinguer charge ferme, provisoire et pondérée |
| 3 | Facturation, mois clos, budget de l'année suivante | Figer un résultat à une date |
| 4 | Compétences, formation, recrutement | Isoler les données sensibles dans un module aux droits séparés |

## Reste de US-007 hors périmètre du lot en cours

- Mention « Aucune analyse du chef de projet » quand un seuil est franchi sans cotation, et règle « une cotation ne masque pas le rouge » sur les saisies de Suivi.
- Recalcul et historisation du statut à l'import et à la saisie : aujourd'hui le statut est calculé et enregistré à la lecture de la fiche et de `GET /api/projets/{id}`.
- Statut dans `GET /api/projets` (liste) et description OpenAPI du bloc `statut_calcule`.
- Seuils modifiables par un utilisateur, avec historique des changements de seuil.

## Dashboards déjà maquettés

- `dashboard-staffing.html` : charge et capacité à 12 semaines, personnes libres ou en surcharge, écarts par profil.
- `dashboard-finance.html` : CA produit et cible, facturation à venir, marge par projet, dépendance aux clients.

## Sources futures

| Donnée | Type d'outil |
| --- | --- |
| Temps, contrats, factures | Outil de gestion |
| Affectations, absences | Outil de staffing |
| Pipelines, déploiements, vulnérabilités | Forge logicielle |
| Affaires en vente | CRM ou espace documentaire |
| Compétences, entretiens | Outil RH |

Règles communes : lecture seule, un compte révocable par source, dernière valeur connue si la source est indisponible, écarts entre sources affichés.

## Avant toute donnée réelle

- Accord écrit de l'organisation propriétaire des données.
- Hébergement validé par son responsable sécurité.
- Connexion par compte d'entreprise avec double authentification.
- Information des personnes concernées et analyse d'impact si nécessaire.
- Fournisseur d'IA validé, ou IA désactivée.

## Interdits

- Importer des salaires individuels, des motifs d'absence ou des données de santé.
- Noter ou classer les personnes.
- Déduire une performance individuelle des temps saisis ou de l'activité sur le code.
