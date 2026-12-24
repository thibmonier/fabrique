# ADR-02 — Twig, Stimulus et Live Components

- **Statut** : accepté
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, DES-01 à DES-05, PRJ-11, DAS-05

## Contexte

Cinq écrans sont à développer. Deux posent une exigence d'interactivité :
le point hebdomadaire, prérempli et saisi en moins de dix minutes (FR-007),
et le dashboard Projets, dont les totaux, graphiques et liste suivent le
filtre (FR-013). API-01 impose par ailleurs que toute action d'écran existe
comme opération d'API, ce qui vaut quelle que soit la technologie d'interface.

## Décision

Twig côté serveur, avec Stimulus et Live Components pour l'interactivité. Pas
de client JavaScript séparé.

## Conséquences

**Favorables.** Un seul langage côté serveur, un seul jeu de droits à vérifier,
pas de duplication des règles d'affichage entre un client et un serveur. Le
rendu en thème clair forcé pour les graphiques (FR-032) et l'export en clair
(FR-034) se maîtrisent au rendu.

**Défavorables.** Les interactions riches coûtent plus cher qu'avec un client
dédié. Le filtre du dashboard, qui doit mettre à jour totaux, graphiques et
liste ensemble, est le point à éprouver en premier.

**À vérifier au démarrage.** Que le point hebdomadaire et le filtre du dashboard
tiennent la cible de deux secondes pour 95 % des requêtes (NFR-001) sans client
séparé. Si l'un des deux ne tient pas, cet ADR est à rouvrir avant d'en
construire d'autres écrans.

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Client JavaScript séparé | Doublerait les règles d'affichage et les points de vérification des droits, pour cinq écrans. API-02 exige déjà que règles et droits soient partagés entre interface et API. |
| Twig seul, sans Stimulus | Ne tiendrait pas FR-013 : un filtre qui recharge toute la page ne donne pas le confort attendu du dashboard. |
