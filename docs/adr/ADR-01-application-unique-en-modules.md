# ADR-01 — Application unique découpée en modules

- **Statut** : accepté
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, décisions à rédiger avant de coder

## Contexte

Le prototype couvre sept domaines — Projet, Temps, Suivi, Pilotage, Intégration,
Assistance, Accès — pour deux profils d'utilisateurs et douze projets fictifs.
Une seule équipe le développe, et la démonstration se déploie en une image.

## Décision

Une application unique, découpée en modules, et non plusieurs services.

Les modules ne communiquent que par identifiant. Un module n'écrit jamais dans
les tables d'un autre. Le module Pilotage lit les autres en lecture seule ;
Intégration écrit par les interfaces d'écriture que les autres exposent.

## Conséquences

**Favorables.** Un seul déploiement, une seule base, aucune latence réseau
interne, aucun besoin de cohérence distribuée. Les règles de calcul restent du
PHP pur appelable directement (CT-03).

**Défavorables.** La séparation des modules n'est pas garantie par le réseau :
elle doit être tenue par un contrôle des dépendances automatisé (NFR-022), sans
quoi elle se dégrade silencieusement.

**À surveiller.** Le lot 1 de `docs/06` prévoit de remplacer un import par un
connecteur. Cela reste possible dans un monolithe modulaire tant que l'interface
d'écriture d'Intégration ne fuit pas vers les autres modules.

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Plusieurs services | Aucun besoin d'échelle indépendante : le volume de référence est de 50 personnes et 100 projets. Le coût d'exploitation serait sans contrepartie. |
| Un monolithe sans modules | Le contrôle des dépendances serait impossible, et la règle « un module n'écrit jamais dans les tables d'un autre » invérifiable. |
