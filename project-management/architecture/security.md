# Sécurité

Principe fondateur, repris de `docs/01` : **tout ce qui n'est pas explicitement
autorisé est refusé** (NFR-005). Les droits sont vérifiés côté serveur, à
l'identique pour l'écran, l'API, les exports et les totaux (NFR-004).

## Authentification

| Sujet | Décision | Source |
| --- | --- | --- |
| Méthode | Comptes locaux, e-mail et mot de passe | `docs/01` |
| Hachage | Composant Security de Symfony | `docs/05` |
| Limitation | Limitation des tentatives de connexion | `docs/05` |
| Session | Cookie de session, `HttpOnly`, `Secure`, `SameSite=Lax` | `docs/05`, cookies sécurisés |
| Compte d'entreprise | **Hors périmètre**, viendra plus tard | `docs/01` |

## Autorisation

Deux rôles, dont les droits sont entièrement énoncés par le tableau de
`docs/01`. Ce tableau est la source : il se traduit en règles, il ne se
réinterprète pas.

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

### Trois règles qui descendent jusque dans les agrégats

Ce sont elles qui distinguent une vérification de droits sérieuse d'un simple
masquage d'écran :

1. **Le filtrage s'applique aux totaux.** Un chef de projet ne voit pas seulement la liste de ses projets : ses totaux ne portent que sur ses projets.
2. **Un total qui permettrait de déduire le coût d'une seule personne est masqué** (NFR-006). À couvrir par un test de droits, pas par une règle d'affichage.
3. **404 plutôt que 403 sur un projet qui n'est pas le sien.** Un 403 révélerait l'existence du projet, et donc la composition du portefeuille de l'entité.

### Tests de droits

FR-028 exige que les tests de droits soient exécutés **sur les deux accès**,
écran et API. C'est la parade à R-12, et la définition de terminé du projet en
fait une condition : « tests verts, y compris ceux des droits ».

Matrice minimale à couvrir : pour chaque opération, les deux rôles, sur un
projet possédé et un projet non possédé, plus l'accès non authentifié.

## Protection des données nominatives

| Donnée | Règle | Source |
| --- | --- | --- |
| Motif d'absence | **Jamais stocké ni affiché** | NFR-007, FR-021 |
| Coût d'une personne | Jamais déductible d'un total | NFR-006 |
| Noms de personnes et de clients | Remplacés par des codes avant tout envoi au modèle d'IA, **notes comprises** | FR-038 |
| Journal | Chaque accès tracé | `docs/03`, module Accès |

### L'anonymisation est le point fragile

FR-038 porte sur du texte libre. Les notes (FR-010) et les justifications de
cotation (FR-008) peuvent contenir un nom qu'aucune table de correspondance ne
connaît. Deux conséquences :

1. Le test automatique exigé par FR-038 doit porter sur **la requête complète**, pas sur les seuls champs structurés.
2. Le remplacement doit être **refusant par défaut** : si un segment de texte ressemble à un nom propre non reconnu, l'appel est bloqué plutôt qu'envoyé. Un faux positif coûte une synthèse ; un faux négatif coûte une fuite.

C'est le risque R-05.

## Aucun chiffre venant du modèle

FR-036 et la règle 6 de `CLAUDE.md` : l'application calcule, l'IA rédige. Les
valeurs sont insérées par l'application après génération, et testées. La parade
se teste, elle ne se promet pas : un test doit vérifier qu'une synthèse dont le
modèle aurait inventé un nombre ne passe pas en production telle quelle.

## Maîtrise du coût et interrupteur

| Exigence | Mise en œuvre |
| --- | --- |
| FR-039 | Chaque appel journalisé avec son coût ; plafond mensuel. Au-delà, l'IA s'arrête et l'application continue (503 `/erreurs/ia-indisponible`). |
| FR-040 | L'IA se coupe par configuration, et **la recette est complète dans cet état**. |

## OWASP — ce qui s'applique ici

| Risque | Traitement | Statut |
| --- | --- | --- |
| Contrôle d'accès défaillant | Droits côté serveur, refus par défaut, tests sur les deux accès | ✅ Spécifié |
| Défaillances cryptographiques | Hachage par le composant Security, TLS par Caddy | ✅ Spécifié |
| Injection | Doctrine en requêtes préparées, validation des entrées, échappement Twig | ✅ Spécifié |
| Conception non sécurisée | Refus par défaut, masquage des totaux déductibles | ✅ Spécifié |
| Mauvaise configuration | Secrets hors du dépôt, `.gitignore` couvrant les `.env` locaux | ✅ Spécifié |
| Composants vulnérables | Analyse des dépendances à chaque livraison | ✅ Spécifié |
| Identification défaillante | Limitation des tentatives, cookies sécurisés | ✅ Spécifié |
| Intégrité des données | Imports rejouables sans doublon, historique des statuts | ✅ Spécifié |
| Journalisation insuffisante | Module Accès : journal des accès ; journal des imports ; journal des appels d'IA | ✅ Spécifié |
| Falsification de requête côté serveur | Un seul appel sortant, vers le fournisseur d'IA, sur une URL de configuration | ✅ Spécifié |
| CSRF | Protection CSRF | ✅ Spécifié (`docs/05`) |
| Politique de sécurité du contenu | En-tête CSP | ✅ Spécifié (`docs/05`) |

## Secrets

Aucun secret dans le dépôt (NFR-009, règle 1). Le `.gitignore` exclut déjà
`.env.local`, `.env.*.local` et les exports (`*.xlsx`, `*.xls`, `/exports/`).
`.claude/settings.local.json` est également exclu.

## Hors périmètre, et pourquoi

| Sujet | Raison |
| --- | --- |
| Compte d'entreprise, fédération d'identité | `docs/01` : viendra plus tard |
| Rôles fins, délégations | `docs/01` : exclu du prototype |
| Chiffrement au repos par colonne | Aucune exigence dans `docs/` ; les données du prototype sont fictives (CD-07) |
| Limitation de débit générale de l'API | Non spécifiée ; l'API n'est pas exposée à des tiers dans le prototype |
