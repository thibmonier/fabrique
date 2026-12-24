# ADR-08 — Outil de suivi régulier des versions

- **Statut** : **proposé — à aligner sur la convention des autres dépôts**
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

## Recommandation

**Renovate**, pour une raison précise : son tableau de bord est littéralement
« une seule issue » qui récapitule l'état des versions, ce que l'exigence
demande. Dependabot sait regrouper des PR, mais n'offre pas ce point de
rassemblement unique, et son regroupement ne couvre pas les avis de sécurité.

Avantage secondaire, utile ici : les cases à cocher du tableau de bord
permettent de déclencher une mise à jour à la pièce. Sur un prototype où la
compatibilité PHP 8.6 de chaque dépendance est à vérifier une par une (CT-01),
c'est exactement le geste attendu.

## Décision

**Aucune pour l'instant.** Ce dépôt doit s'aligner sur ce que `sylius-b2b-demo`,
`cve-alert` et les autres utilisent déjà : une convention commune vaut mieux
qu'un choix localement optimal. Cette information n'est pas dans ce dépôt.

À trancher en indiquant l'outil retenu ailleurs, puis à acter ici.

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
