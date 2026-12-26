# ADR-08 — Outil de suivi régulier des versions

- **Statut** : accepté
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, section « Maintenance des versions », NFR-026

## Contexte

Les versions de la pile sont datées de décembre 2026 et `docs/05` demande de les
vérifier avant de figer `composer.json`. Une vérification manuelle ne tient pas
dans la durée.

L'exigence, telle qu'elle est posée : un passage régulier et automatisé sur les
versions des outils et des dépendances, dont les constats sont **regroupés dans
une seule issue ou pull request**, jamais une par dépendance.

## Options

| | Renovate | Dependabot |
| --- | --- | --- |
| Tableau de bord en **une seule issue** | Oui, activé par défaut — « Dependency Dashboard », résumé des mises à jour ouvertes et en attente, et des problèmes de configuration | **Aucun équivalent** |
| Regroupement des PR | Oui | Oui, par motif de nom, type de dépendance, niveau semver, et entre répertoires — mais **uniquement pour les mises à jour de version** |
| Déclenchement d'une PR unitaire | Case à cocher depuis l'issue de tableau de bord | Non |
| Composer | Oui | Oui |
| Mise en place | Application à installer, ou auto-hébergement | Intégré à GitHub |

## Décision

**Aucun outil externe pour le prototype.** Le contrôle régulier s'appuie sur ce
qui est déjà installé :

| Étape | Moyen |
| --- | --- |
| Avis de sécurité PHP | `composer audit` |
| Avis de sécurité JavaScript, si une dépendance front existe | `npm audit` |
| Image de base | Comparaison de l'étiquette de l'image Docker avec la version publiée |
| Versions disponibles | `composer outdated --direct` |
| Analyse | Compatibilité et criticité, pour pouvoir lancer la mise à jour dans la foulée |
| Restitution | **Une seule issue ou pull request**, jamais une par dépendance |

L'analyse est le cœur de la décision : le contrôle ne se contente pas de lister
des versions en retard, il indique pour chacune si la montée est compatible avec
PHP 8.6 et quelle est sa criticité, afin que la mise à jour puisse être lancée
immédiatement derrière plutôt que d'ouvrir une enquête.

**Renovate n'est pas écarté** : c'est un bon candidat pour l'architecture
définitive, et son tableau de bord en une seule issue correspond exactement à
l'exigence. Il est simplement hors de propos pour un prototype, dont la raison
d'être est de répondre à PT-04 et PT-05 et non d'installer une chaîne
d'outillage.

## Pourquoi pas Renovate dès maintenant

| Argument | Portée |
| --- | --- |
| Installation d'une application externe ou auto-hébergement | Coût de mise en place sans rapport avec l'enjeu du prototype |
| Configuration à écrire et à maintenir | Le prototype a peu de dépendances et une seule équipe |
| `composer audit` est déjà requis | L'analyse des dépendances à chaque livraison (NFR-009) est de toute façon à faire |

À reconsidérer au passage en v0, quand le nombre de dépendances et la durée de
vie du dépôt le justifieront.

## Conséquences, quel que soit l'outil

**Favorables.** La pile s'entretient sans effort régulier, et la vérification de
compatibilité PHP 8.6 devient une liste à traiter plutôt qu'une enquête.

**Défavorables.** Un regroupement trop large produit une PR qu'on ne relit plus.
À cadrer : regrouper les mises à jour correctives, mais sortir les mises à jour
majeures en PR distinctes — une montée majeure de Symfony ou d'API Platform ne
se relit pas au milieu d'une dizaine d'autres.

**À ne pas confondre.** Ce contrôle régulier ne remplace pas l'analyse des
dépendances à chaque livraison (NFR-009) : celle-ci bloque une livraison
vulnérable, celui-là entretient la pile sans attendre qu'une livraison la
révèle. Les deux coexistent.

## Mise en œuvre (US-002)

| Élément | Choix |
| --- | --- |
| Relevé | `Tools/veille/releve.sh`, dans Docker uniquement (il refuse de tourner ailleurs) : `composer outdated --direct --locked`, `composer audit --locked`, `importmap:outdated` et `importmap:audit`, tags publiés de l'image sur Docker Hub. Il rend un seul document JSON ; une étape en échec y figure sous `erreurs`, jamais en silence. |
| `npm audit` | Sans objet : le dépôt n'a pas de `package.json`. Les dépendances front vivent dans `importmap.php` ; les commandes `importmap:audit` et `importmap:outdated` de `symfony/asset-mapper`, déjà installé, jouent ce rôle. |
| Analyse | `Tools/veille/analyse.php` : criticité (avis de sécurité, remontés en tête quel que soit l'écart), compatibilité PHP 8.6 (exigence `php` de la dernière version, contre la cible), risque de rupture (écart de version), contrainte de `composer.json` à modifier. Ne lance aucune mise à jour. |
| Restitution | Une seule issue, étiquette `veille`, mise à jour en place (`.github/workflows/veille.yml`). |
| Fréquence | Hebdomadaire (lundi). Choix provisoire : la question reste ouverte avec le Product Owner (US-002). |
| Test | `tests/Veille/AnalyseTest.php`, sur des relevés figés (`tests/fixtures/veille/`), sans réseau. |

Limites assumées : une montée majeure dont l'exigence PHP est illisible n'est pas proposée à la mise à jour immédiate ; seules les 100 dernières étiquettes de l'image sont lues ; les actions d'intégration continue citées par `docs/05-architecture.md` ne sont pas couvertes.

## Renovate, pour l'architecture définitive

Renovate **reste candidat pour l'architecture définitive**, écarté pour le prototype seulement. Son tableau de bord (« Dependency Dashboard ») est une issue unique native, qui répond à l'exigence sans script à maintenir ; il couvre aussi les actions d'intégration continue. À rouvrir au passage en v0, quand le nombre de dépendances ou la durée de vie du dépôt le justifiera : `Tools/veille/` serait alors supprimé.
