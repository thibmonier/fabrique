# Conception de l'API

Principe directeur, FR-027 : **toute action possible à l'écran existe comme
opération d'API**, et un test échoue si une action n'en a pas. L'API n'est pas
un ajout : c'est le même chemin que les écrans, avec les mêmes règles et les
mêmes droits (FR-028). Le contrat OpenAPI est généré et vérifié en intégration
continue (FR-029, NFR-023).

Style REST, exposé par API Platform 5. Préfixe `/api`. Les listes sont paginées
et filtrables (`docs/05`).

## Authentification

Comptes locaux avec mot de passe, haché par le composant Security, avec
limitation des tentatives (NFR-008). La connexion par compte d'entreprise est
hors périmètre.

| Méthode | Chemin | Rôle |
| --- | --- | --- |
| `POST` | `/api/login` | Ouvre une session |
| `POST` | `/api/logout` | Ferme la session |
| `GET` | `/api/me` | Profil courant et droits effectifs |

```json
// POST /api/login — requête
{ "email": "camille.roux@example.invalid", "password": "..." }

// 200 — réponse
{
  "id": "U01",
  "role": "chef_de_projet",
  "collaborateur_id": "C01",
  "droits": {
    "projets_visibles": "les_siens",
    "cout_journalier": false,
    "finances_entite": false
  }
}

// 401 — identifiants invalides
{ "type": "/erreurs/identifiants-invalides", "title": "Identifiants invalides", "status": 401 }

// 429 — trop de tentatives
{ "type": "/erreurs/trop-de-tentatives", "title": "Trop de tentatives", "status": 429, "retry_after": 300 }
```

## Projets

| Méthode | Chemin | FR | Notes |
| --- | --- | --- | --- |
| `GET` | `/api/projets` | FR-001 | Tri par dérive par défaut. Un chef de projet ne reçoit que les siens. |
| `GET` | `/api/projets/{id}` | FR-002, FR-004 | Vendu, consommé, reste à faire, atterrissage, marges. |
| `GET` | `/api/projets/{id}/calculs/{indicateur}` | FR-004 | Détail d'un calcul : formule, termes, résultat. |
| `GET` | `/api/projets/{id}/lots` | FR-003 | Lots et dernier reste à faire par lot. |
| `PUT` | `/api/projets/{id}/lots/{lot}/reste-a-faire` | FR-003 | Historisé avec auteur et date. |
| `GET` | `/api/projets/{id}/echeances` | FR-005 | À facturer, facturé, encaissé. |
| `GET` | `/api/projets/{id}/staffing` | FR-006 | 8 semaines, ferme et provisoire distingués. |

```json
// GET /api/projets?tri=derive&page=1 — réponse 200
{
  "membres": [
    {
      "id": "P001",
      "nom": "Portail adhérents",
      "client": "C-017",
      "type": "Forfait",
      "chef_de_projet_id": "C01",
      "sante": "rouge",
      "jours_vendus": 320,
      "consomme": 214,
      "reste_a_faire": 146,
      "atterrissage": 360,
      "derive": 0.125,
      "marge_vendue": 0.359,
      "marge_a_terminaison": 0.279,
      "prochain_jalon": { "libelle": "Recette usager", "date": "2027-02-05" },
      "statut_depuis": "2026-12-08T09:12:00Z",
      "critere_declencheur": "derive"
    }
  ],
  "total": 12,
  "page": 1,
  "par_page": 25,
  "fraicheur": { "dernier_import": "2026-12-22T18:40:00Z" }
}
```

```json
// PUT /api/projets/P001/lots/L2/reste-a-faire — requête
{ "jours": 42.5, "date_saisie": "2026-12-24" }

// 200 — réponse : la saisie, et le statut recalculé
{
  "saisie": { "lot": "L2", "jours": 42.5, "date_saisie": "2026-12-24", "auteur_id": "U01" },
  "projet": { "atterrissage": 368, "derive": 0.15, "sante": "rouge", "critere_declencheur": "derive" }
}

// 403 — le projet n'appartient pas au chef de projet
{ "type": "/erreurs/acces-refuse", "title": "Accès refusé", "status": 403 }

// 422 — valeur invalide
{
  "type": "/erreurs/validation", "title": "Saisie invalide", "status": 422,
  "violations": [ { "champ": "jours", "message": "Doit être positif ou nul." } ]
}
```

## Point hebdomadaire et suivi

| Méthode | Chemin | FR | Notes |
| --- | --- | --- | --- |
| `GET` | `/api/projets/{id}/points/{semaine}` | FR-007 | Prérempli : données importées et semaine précédente. |
| `PUT` | `/api/projets/{id}/points/{semaine}` | FR-008, FR-009 | Cotations et confiance. |
| `GET` | `/api/projets/{id}/notes` | FR-010 | Filtrable par type, recherchable. |
| `POST` | `/api/projets/{id}/notes` | FR-010 | Datée, attribuée, typée. |
| `POST` | `/api/projets/{id}/arbitrages` | FR-011 | Cause, options et échéance obligatoires. |
| `POST` | `/api/arbitrages/{id}/reponse` | FR-011 | Directeur seulement. |
| `POST` | `/api/projets/{id}/points/{semaine}/synthese` | FR-035 | Propose une synthèse. Rien n'est publié sans validation. |

```json
// PUT /api/projets/P001/points/2027-01-11 — requête
{
  "cotations": {
    "delais":   { "note": "rouge",  "tendance": "degradation", "justification": "Recette décalée de 3 semaines." },
    "perimetre_qualite": { "note": "orange", "tendance": "stable", "justification": "..." },
    "budget":   { "note": "rouge",  "tendance": "degradation", "justification": "..." },
    "relation_client": { "note": "vert", "tendance": "stable", "justification": "..." }
  },
  "confiance_prochain_jalon": 2,
  "analyse": "..."
}

// 200 — réponse
{
  "semaine": "2027-01-11",
  "statut_global": "rouge",
  "confiance_prochain_jalon": 2,
  "ecart_confiance_semaine_precedente": -1,
  "impose_par_seuil": true,
  "critere_declencheur": "derive"
}

// 422 — le statut global est plus favorable que le pire axe, sans justification
{
  "type": "/erreurs/validation", "title": "Cotation incohérente", "status": 422,
  "violations": [ { "champ": "statut_global", "message": "Ne peut pas être meilleur que le pire axe sans justification." } ]
}
```

```json
// POST /api/projets/P001/arbitrages — requête
{
  "type": "decision",
  "cause": "Le client refuse le périmètre de la recette.",
  "options": [ "Décaler le jalon de 3 semaines", "Réduire le périmètre de la recette" ],
  "echeance": "2027-01-20"
}

// 201 — réponse
{ "id": "A014", "statut": "ouvert", "demande_le": "2027-01-11", "echeance": "2027-01-20" }

// 422 — options ou échéance manquantes
{
  "type": "/erreurs/validation", "title": "Demande incomplète", "status": 422,
  "violations": [ { "champ": "options", "message": "Au moins une option est requise." } ]
}
```

## Accueils et dashboards

| Méthode | Chemin | FR | Notes |
| --- | --- | --- | --- |
| `GET` | `/api/accueil` | FR-015 à FR-019 | Selon le profil. Alertes classées, expliquées, 5 au plus. |
| `GET` | `/api/alertes` | FR-016 | Liste complète, au-delà des 5 de l'accueil. |
| `GET` | `/api/decisions` | FR-019 | Directeur : projets critiques avec cause, options, échéance. |
| `GET` | `/api/activite?semaines=4` | FR-021 | Ferme, provisoire, congés, sans mission, intercontrat. |
| `GET` | `/api/entite/chiffres-cles` | FR-022 | Directeur seulement. |
| `GET` | `/api/dashboards/projets` | FR-012, FR-013 | Filtres : santé, type, chef de projet, site. |

```json
// GET /api/accueil — réponse 200, profil chef de projet
{
  "profil": "chef_de_projet",
  "alertes": [
    {
      "gravite": "rouge",
      "depuis": "2026-12-08T09:12:00Z",
      "projet_id": "P001",
      "regle": "Dérive supérieure à 10 %",
      "valeur": 0.125,
      "seuil": 0.10,
      "explication": "L'atterrissage dépasse le vendu de 40 jours.",
      "lien_action": "/projets/P001/lots",
      "analyse_chef_de_projet": null
    }
  ],
  "alertes_total": 7,
  "fraicheur": { "dernier_import": "2026-12-22T18:40:00Z" }
}

// 200 — aucune alerte : la réponse reste utile (FR-018)
{
  "profil": "chef_de_projet",
  "alertes": [],
  "prochaines_echeances": [ { "projet_id": "P004", "libelle": "Revue mensuelle", "date_prevue": "2027-01-26" } ],
  "dernier_controle": "2026-12-24T07:00:00Z"
}
```

```json
// GET /api/entite/chiffres-cles — 403 pour un chef de projet (FR-022, NFR-004)
{ "type": "/erreurs/acces-refuse", "title": "Accès refusé", "status": 403 }
```

## Imports

| Méthode | Chemin | FR | Notes |
| --- | --- | --- | --- |
| `POST` | `/api/imports` | FR-026 | Dépôt d'un CSV. Erreurs ligne par ligne. |
| `GET` | `/api/imports/{id}` | FR-024 | Date, auteur, lignes, rejets. |
| `GET` | `/api/anomalies` | FR-023 | Éléments non reliés. |
| `GET` | `/api/correspondances` | FR-023 | Table de correspondance des identifiants. |

```json
// POST /api/imports — multipart : fichier + type
// 200 — réponse : l'import n'est jamais partiellement silencieux
{
  "id": "IMP-0042",
  "fichier": "temps.csv",
  "importe_le": "2026-12-24T08:05:00Z",
  "auteur_id": "U09",
  "lignes_lues": 527,
  "lignes_creees": 12,
  "lignes_mises_a_jour": 509,
  "lignes_rejetees": 6,
  "rejets": [
    { "ligne": 118, "motif": "Doublon exact, ligne ignorée." },
    { "ligne": 204, "motif": "Projet inconnu : P099. Anomalie créée, aucun objet créé." }
  ],
  "lignes_absentes_signalees": [ { "cle": "T-0311", "motif": "Présente au précédent import, absente de celui-ci." } ]
}
```

## Codes d'erreur

Format RFC 7807 (`application/problem+json`), messages en français (NFR-025).

| Statut | `type` | Quand |
| --- | --- | --- |
| 400 | `/erreurs/requete-invalide` | Requête malformée |
| 401 | `/erreurs/identifiants-invalides` | Non authentifié |
| 403 | `/erreurs/acces-refuse` | Authentifié mais non autorisé. **Réponse par défaut** : tout ce qui n'est pas explicitement autorisé est refusé (NFR-005). |
| 404 | `/erreurs/introuvable` | Ressource inexistante, ou invisible pour ce profil |
| 409 | `/erreurs/conflit` | Saisie concurrente sur le même lot et la même date |
| 422 | `/erreurs/validation` | Données refusées, avec `violations` champ par champ |
| 429 | `/erreurs/trop-de-tentatives` | Limitation des tentatives de connexion |
| 503 | `/erreurs/ia-indisponible` | L'IA est coupée ou le plafond est atteint. **L'application continue** (FR-039, FR-040). |

Un point mérite attention : **403 et 404 ne doivent pas trahir l'existence d'un
projet**. Pour un chef de projet, un projet qui n'est pas le sien répond 404, pas
403 — sans quoi l'API révélerait la liste des projets de l'entité.

## Pagination et filtres

Toutes les listes : `?page=`, `?par_page=` (25 par défaut, 100 au plus), `?tri=`.
Les filtres du dashboard (FR-013) s'appliquent **aux totaux, aux graphiques et à
la liste ensemble** : `?sante=`, `?type=`, `?chef_de_projet=`, `?site=`.

## Limitation de débit

Seule la connexion est limitée, au titre de NFR-008. Le prototype n'expose pas
l'API à des tiers : aucune autre limitation n'est spécifiée, et en inventer une
reviendrait à ajouter une exigence absente de `docs/`.
