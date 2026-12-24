# ADR-04 — Le format CSV de `docs/03-donnees.md` comme contrat des connecteurs

- **Statut** : accepté
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, `docs/03-donnees.md`, INT-01, INT-04, INT-05

## Contexte

Le prototype importe par fichier. Le lot 1 de `docs/06` prévoit de remplacer un
import par un connecteur « sans toucher aux calculs ». Le format d'échange est
donc un contrat, pas un détail d'implémentation.

## Décision

Le format commun des connecteurs est celui de `docs/03-donnees.md` : CSV,
UTF-8, séparateur `;`, décimales avec un point, dates `AAAA-MM-JJ`, première
ligne d'en-têtes, une semaine désignée par la date de son lundi. Chaque fichier
porte la clé d'unicité que ce document lui donne.

Le module Intégration traduit ce format vers les interfaces d'écriture des
autres modules. Les calculs ne connaissent ni la source ni le format.

## Conséquences

**Favorables.** La clé d'unicité par fichier rend la rejouabilité (INT-04)
vérifiable ligne à ligne. Remplacer un import par un connecteur revient à
écrire un nouveau producteur du même format, sans toucher aux calculs.

**Défavorables.** Le CSV ne porte pas de typage : la validation est entièrement
à la charge d'Intégration, et les erreurs doivent être listées ligne par ligne
(FR-026).

**À tenir.** Les règles d'import de `docs/03` sont des exigences, pas des
conseils : une ligne connue est mise à jour et jamais dupliquée, une ligne en
erreur est rejetée sans bloquer les autres, un identifiant inconnu crée une
anomalie et non un objet, un import ne supprime rien, et chaque import conserve
sa date, son auteur, son nombre de lignes et ses rejets.

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| JSON ou XML | Le jeu fictif et les cas limites existent déjà en CSV, et `resultats_attendus.json` a été recalculé à partir d'eux. Changer de format invaliderait la référence de test. |
| Un format par source | Multiplierait les traducteurs et ferait fuir la forme de la source vers les modules métier. |
