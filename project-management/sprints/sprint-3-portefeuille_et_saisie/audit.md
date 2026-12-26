# Audit technique et sécurité — sprint 3

Étape 5 de l'ordre de travail d'un écran (`docs/04-design-system.md`). Audit du 26/12/2026,
après l'audit UI/UX de l'étape 4 (`audit-uiux.md`).

| | |
| --- | --- |
| Pile détectée | Symfony seule — un seul `composer.json`, aucun `package.json` |
| Mode | **Séquentiel**, conduit dans la session, sans équipe d'agents |
| Commit | `af31593` (branche `feature/sprint-3-portefeuille_et_saisie`) |
| Volume | `src/` 222 fichiers, 9 757 lignes · `tests/` 89 fichiers, 12 144 lignes |

Mono-stack, donc pas d'équipe parallèle : le surcoût de coordination dépasserait le temps
gagné, comme le dit la commande d'audit elle-même.

## Score global : 92/100

| Axe | Score | |
| --- | --- | --- |
| Architecture | **25/25** | Aucune violation, aucune zone non couverte |
| Qualité du code | **22/25** | 5 méthodes de plus de 30 lignes, `CHANGELOG.md` absent |
| Tests | **20/25** | Pyramide inversée, deux tests non exécutés |
| Sécurité | **25/25** | Les dix points OWASP 2025, aucune vulnérabilité |

## 1. Architecture — 25/25

| Contrôle | Résultat |
| --- | --- |
| Dépendances entre modules (Deptrac) | **0 violation, 0 non couverte**, 736 autorisées |
| `lint:container` | Aucune erreur |
| Règle de calcul à un seul endroit | `src/Pilotage` reste en PHP pur, sans base ni framework |
| Couches | Présentation → Application → Domaine ← Infrastructure respectée |

Les 736 dépendances autorisées sont toutes déclarées : aucune ne passe par une exception.

## 2. Qualité du code — 22/25

| Contrôle | Résultat |
| --- | --- |
| PHPStan niveau maximal, sans liste tolérée | **Aucune erreur** sur `src/` et `tests/` |
| Style PER-CS 3.0 | **0 fichier sur 319** à corriger |
| `lint:twig` | 19 fichiers valides |
| `lint:yaml` | 20 fichiers valides |

**−3 points, pour deux motifs :**

**Cinq méthodes dépassent 30 lignes** (barème : −1 chacune). Les trois plus longues sont des
catalogues de contrat d'API : `OperationCatalog::all` (90 lignes), `SchemaCatalog::components`
(50), `SchemaCatalog::properties` (33). Ce sont des déclarations littérales, pas de la logique
ramifiée — leur complexité cyclomatique est de 1. Les découper n'améliorerait pas la
lisibilité, mais la règle 04 ne distingue pas, et l'écart est réel.

Au total, **29 méthodes dépassent 20 lignes** (la limite de la règle 04), contre 6 au sprint 2.
La majorité sont des constructeurs à injection multiple, de 21 à 27 lignes : c'est une
conséquence de l'injection par constructeur que la règle 04 impose par ailleurs.

**`CHANGELOG.md` est absent**, alors que la règle 10 l'exige au format Keep a Changelog. Signalé
au sprint 2, non traité depuis.

### Hors périmètre, par décision

`scripts/` et `Tools/` sont des scripts autonomes qui accompagnent le projet. **Décision du
Product Owner du 26/12/2026**, inscrite dans `docs/05` : le style et les normes s'y appliquent,
l'architecture, la couverture et les tests non. Leurs 122 erreurs au niveau maximal de PHPStan
ne sont donc **pas un constat de qualité** : c'est un périmètre assumé.

Vérifié : `php-cs-fixer` couvre bien ces 5 fichiers, et ils passent.

## 3. Tests — 20/25

```
OK, but there were issues!
Tests: 1001, Assertions: 8022, Skipped: 1, Incomplete: 1
Lignes                   : 98,31 %  (2151/2188, seuil 90 %)
Branches src/Pilotage    : 96,54 %  (307/318,  seuil 90 %)
Branches src/Acces       : 90,12 %  (228/253,  seuil 85 %)
```

Les trois seuils sont tenus, et `src/Acces` repasse au-dessus de 90 % pour la première fois
(89,96 % au sprint 2).

**−5 points, pour deux motifs :**

**La pyramide est inversée**, et l'écart se creuse. Mesure en **méthodes** de test, pas en
fichiers :

| Niveau | Tests | Part | Cible de la règle 07 |
| --- | --- | --- | --- |
| Unitaires | 89 | **18,7 %** | ~70 % |
| Intégration | 347 | **73,1 %** | ~20 % |
| Bout en bout | 39 | 8,2 % | ~10 % |

L'inversion s'explique : les droits se prouvent à la frontière HTTP, et la parité écran/API ne
se teste pas autrement. Mais c'est un écart à une règle écrite, pas une neutralité, et il est
signalé pour la troisième fois.

**Deux tests ne s'exécutent pas**, chacun pour une raison documentée :

| Test | Raison |
| --- | --- |
| `tests/Acces/ChannelParityTest` (ignoré) | `/api/projets/{id}/calculs/{indicateur}` n'existe pas : la définition de terminé d'`US-006` n'est pas satisfaite |
| `tests/Panther/ProjectListScreenTest` (incomplet) | Écart daté du 26/12/2026 : la colonne « Atterrissage » écrit `— j` au lieu de « non calculable » |

Un troisième, `tests/Performance/ReadTimeMeasurementTest`, ne s'exécute que sur demande
explicite (`MEASURE_ADR03=1`) : c'est la mesure d'ADR-03, volontairement hors suite.

## 4. Sécurité — 25/25

OWASP Top 10:2025, chaque point vérifié sur l'application qui tourne, non supposé.

| # | Menace | Constat |
| --- | --- | --- |
| A01 | Contrôle d'accès | Portes serveur dans 8 fichiers de `src/Acces` et `src/Web` ; refus par défaut |
| A02 | Mauvaise configuration | **Les neuf en-têtes obligatoires présents** : CSP, X-Content-Type-Options, X-Frame-Options, HSTS, Referrer-Policy, COOP, COEP, CORP, Permissions-Policy |
| A03 | Chaîne d'approvisionnement | `composer audit` : **aucune vulnérabilité**. Nouvelles dépendances `symfony/ux-live-component` et `symfony/ux-twig-component` v3.9.1, **licence MIT** |
| A04 | Défaillances cryptographiques | Argon2id ; **aucun secret littéral** dans `src/` ni `config/` |
| A05 | Injection | **Aucune concaténation SQL** dans tout `src/` |
| A06 | Conception non sûre | `login_throttling` à 5 tentatives |
| A07 | Authentification | Session de 1800 s, invalidée à la déconnexion |
| A08 | Intégrité | CI verte requise avant tout merge |
| A09 | Journalisation | `journal_acces` : **26 lignes** écrites |
| A10 | Conditions exceptionnelles | JSON invalide sur `/api/login` → **400 `application/problem+json`**, sans trace |

**Aucune action de sécurité.** C'est le deuxième sprint consécutif où cet axe est au maximum.

### Une seule mise à jour disponible

`phpunit/phpunit` 13.5.5 → 13.5.6, correctif mineur. Aucune autre dépendance directe n'est en
retard. C'est exactement ce que la veille d'`US-002` doit remonter : à vérifier au prochain
passage.

## 5. Les cinq actions prioritaires

| # | Action | Impact | Effort |
| --- | --- | --- | --- |
| 1 | Exposer le détail de calcul par l'API et fermer le test ignoré | `US-006` satisfait enfin sa définition de terminé | Moyen |
| 2 | Trancher la pyramide : rééquilibrer, ou inscrire l'écart et sa raison dans `docs/05` | +3 | Faible si on documente |
| 3 | Créer `CHANGELOG.md` (règle 10) | +1 | Faible |
| 4 | Clore le test incomplet : écrire « non calculable » dans la colonne « Atterrissage » | Écart du 26/12 fermé | Faible |
| 5 | Documenter l'exception des catalogues de contrat, ou les découper | +2 | Faible |

Les actions 2 et 5 ont la même forme : **soit le code change, soit la règle le dit**. Une règle
écrite qu'on enfreint à chaque sprint sans le consigner perd sa valeur de règle.

## 6. Ce que cet audit n'a pas vérifié

- **Mode développement** : la pile tourne en `dev`. Les en-têtes et les pages d'erreur de
  production n'ont pas été éprouvés tels qu'ils seront servis.
- **Aucune charge** : les temps d'ADR-03 datent du sprint 2 et n'ont pas été rejoués sur le
  code du sprint 3, qui ajoute trois écrans de lecture.
- **TLS et vault** : hors périmètre du prototype, aucun déploiement n'existe.
- **`doctrine:schema:validate`** reste en désaccord, comme sur `main` et hors CI : la plupart
  des tables n'ont pas d'entité Doctrine, par conception.
- La mesure de couverture a été lancée **une seule fois, en isolation**. La leçon du sprint 2
  tient : deux mesures concurrentes sur la même base de test produisent des échecs qui
  n'existent pas.
