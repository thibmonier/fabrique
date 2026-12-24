# ADR-05 — Déploiement de la démonstration sur Railway

- **Statut** : accepté, sous réserve de vérification
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, PT-06

## Contexte

PT-06 demande de déployer la démonstration pour prouver que la pile tient
ensemble, tous les écrans passant par l'API, sans extension bloquante. La
démonstration ne porte que des données fictives.

## Décision

Déployer sur Railway, ou un équivalent, à partir de l'image Docker du projet.

## Conséquences

**Favorables.** Déploiement à partir du dépôt, PostgreSQL géré, coût adapté à
une démonstration.

**Défavorables.** Dépendance à un service externe pour un test qui conditionne
PT-06.

**À vérifier au démarrage.** Que FrankenPHP avec Caddy et PostgreSQL s'y
déploient, et que les extensions nécessaires à PHP 8.6 y sont disponibles
(CT-02). La couverture de tests ne s'exécute pas sur cette plateforme : elle se
collecte hors de FrankenPHP, par le SAPI CLI, dans l'intégration continue
(CT-15).

**Règle absolue.** Aucune donnée réelle n'est chargée sur la démonstration
(CD-07, CR-04).

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Serveur autogéré | Coût d'exploitation sans rapport avec l'enjeu d'une démonstration de prototype. |
| Plateforme sans conteneur | L'image Docker est le livrable de déploiement ; une plateforme qui ne l'accepte pas obligerait à maintenir deux chemins de build. |
