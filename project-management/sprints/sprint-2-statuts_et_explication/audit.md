# Audit complet — fin du sprint 2

| | |
| --- | --- |
| Date | 2026-12-26 |
| Commit | `33c6544` |
| Stack détectée | Symfony seule (12 paquets `symfony/*`, aucun `package.json`) |
| Mode d'exécution | Séquentiel — un seul stack, donc aucun surcoût d'équipe |
| Score global | **95 / 100** |

La porte de décision de `/bear-team:audit` impose le mode séquentiel dès qu'une seule
technologie est détectée : la parallélisation ne devient rentable qu'à partir de deux stacks.
Fast mode inactif, donc aucune confirmation de coût n'était requise.

## Architecture — 25 / 25

| Contrôle | Résultat |
| --- | --- |
| Dépendances entre modules (Deptrac) | 0 violation, 0 non couvert, 542 autorisées |
| `src/Pilotage` en PHP pur | Aucun `use Doctrine`, `Symfony` ni `ApiPlatform` |
| Écriture croisée entre modules | `historique_statuts` écrit par `src/Suivi` seul |
| Lecture croisée | `src/Web` lit `couts_profils` sans jamais y écrire |
| Taille des classes | Maximum 147 lignes (limite 200) |

Aucune violation. Le point le plus solide de l'audit : la règle « une règle de calcul existe à un
seul endroit » est vérifiée mécaniquement par Deptrac, pas affirmée.

## Qualité du code — 23 / 25

| Contrôle | Résultat |
| --- | --- |
| PHPStan niveau max, sans liste tolérée | Aucune erreur |
| PER-CS 3.0 | 0 fichier sur 246 |
| `lint:container` | Tous les services injectés avec des types compatibles |
| `lint:twig` / `lint:yaml` | 14 et 18 fichiers valides |
| `declare(strict_types=1)` | 173 fichiers sur 173 |

Deux écarts, −1 point chacun :

- **Six méthodes dépassent 20 lignes** (règle 04) : `OperationCatalog` 56, `SchemaCatalog` 50,
  `Version20261224010001` 43, `MarginFigures` 26, `IdleSessionListener` et `ImportOpenApi` 22.
  Les deux plus longues sont des catalogues déclaratifs, ce qui rend la violation discutable,
  mais la règle ne prévoit pas d'exception.
- **`CHANGELOG.md` est absent**, alors que la règle 10 l'exige au format Keep a Changelog.
  C'est le seul livrable documentaire manquant : README, 10 ADR et `docs/openapi.yaml` sont là.

## Tests — 22 / 25

| Contrôle | Résultat | Seuil |
| --- | --- | --- |
| Suite complète | 811 tests, 4771 assertions, 1 ignoré | — |
| Couverture des lignes | 98,33 % | 90 % |
| Branches du code de calcul (`src/Pilotage`) | 96,18 % (277/288) | 90 % |
| Branches du contrôle d'accès (`src/Acces`) | 89,96 % (224/249) | 85 % |
| Tests risqués ou sans assertion | 0 | 0 |
| Temps injecté, pas de `sleep` réel | `$this->clock->sleep()` (horloge de test) | — |

Deux écarts :

- **La pyramide est inversée** (règle 07 : ~70 % unitaires, ~20 % intégration, ~10 % E2E) :

  | Couche | Méthodes | Part | Cible |
  | --- | --- | --- | --- |
  | Unitaires (`Pilotage`, `Unit`, `Suivi`, `Veille`) | 102 | 25 % | ~70 % |
  | Intégration (`Acces`, `Api`, `Integration`, `Consistency`) | 220 | 55 % | ~20 % |
  | E2E (`Functional`, `Panther`) | 75 | 18 % | ~10 % |

  L'inversion s'explique : les droits se prouvent à la frontière HTTP, et la parité
  écran / API ne se teste pas autrement. Elle reste un écart à une règle énoncée.
  −2 points.
- **Un test reste ignoré** : `/api/projets/{id}/calculs/{indicateur}` n'existe pas, donc le détail
  de calcul de `US-006` est absent de l'API. La définition de terminé exige « fonction disponible
  par l'API ». −1 point.

## Sécurité — 25 / 25

| Contrôle | Résultat |
| --- | --- |
| Secrets littéraux, motifs de clé (`sk_live_`, `ghp_`, `AKIA`) | Aucun |
| Fichiers sensibles suivis (`.env`, `.pem`, `.key`, `credentials`) | Aucun — seul `.env.example` |
| `composer audit` | Aucun avis de vulnérabilité |
| Mots de passe | Argon2id, 128 MiB, t ≥ 3 |
| Brute-force | `login_throttling`, 5 tentatives |
| En-têtes | 9 présents : CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, COOP, COEP, CORP |
| Injection SQL | `executeQuery($sql, $params, $types)`, paramétré et typé |
| Journal de sécurité | `AccessJournal` + `SecurityAuditSubscriber`, 22 lignes réellement écrites |
| Données personnelles dans le journal | Empreintées : `hash_hmac` tronqué à 16 caractères |

Aucune déduction. L'empreinte des identifiants dans le journal mérite d'être soulignée :
« enough to spot the same target twice, useless to recover the address ».

## Synthèse

| Axe | Score |
| --- | --- |
| Architecture | 25 / 25 |
| Qualité du code | 23 / 25 |
| Tests | 22 / 25 |
| Sécurité | 25 / 25 |
| **Total** | **95 / 100** |

## Actions prioritaires

| # | Action | Impact | Effort |
| --- | --- | --- | --- |
| 1 | Exposer le détail de calcul par l'API (`/api/projets/{id}/calculs/{indicateur}`) et fermer le test ignoré | +1, et `US-006` tient sa définition de terminé | Moyen |
| 2 | Créer `CHANGELOG.md` au format Keep a Changelog | +1, règle 10 satisfaite | Faible |
| 3 | Décider du sort de la pyramide : rééquilibrer vers l'unitaire, ou inscrire l'écart et sa raison dans `docs/05` | +2 | Moyen |
| 4 | Découper les six méthodes au-dessus de 20 lignes, ou documenter l'exception des catalogues déclaratifs | +1 | Faible |

Aucune action de sécurité : cet axe est au maximum.

## Fiabilité de cette mesure

La mesure de couverture a dû être relancée. Mes deux premières exécutions se sont chevauchées
sur la même base de test et les mêmes fichiers de couverture, produisant 39 puis 47 échecs qui
n'existent pas : les deux résultats se contredisaient entre eux, ce qu'un vrai défaut n'aurait pas
fait. Seuls les chiffres de la troisième exécution, lancée seule après vérification qu'aucun
processus ne tournait, figurent ici.

Les trois autres axes reposent sur des outils déterministes, insensibles à ce problème.

Trois constats ont par ailleurs failli être écrits à tort, à partir de `grep` trop étroits :
« aucune limitation des tentatives » (le motif cherchait `limiter`, la clé s'appelle
`login_throttling`), « aucune journalisation de sécurité » (le journal écrit en base, pas dans un
logger PSR) et « `sleep()` dans les tests » (c'est une horloge injectée, ce que la règle 07 exige).
Chacun a été vérifié avant d'être écrit.
