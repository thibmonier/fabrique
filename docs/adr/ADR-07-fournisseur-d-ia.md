# ADR-07 — Fournisseur d'IA derrière un point d'accès unique

- **Statut** : accepté pour l'interface ; fournisseur non choisi
- **Date** : 2026-12-24
- **Référence** : `docs/05-architecture.md`, IA-01, IAG-01 à IAG-08

## Contexte

L'IA rédige une proposition de synthèse du point hebdomadaire. Elle ne calcule
rien : IAG-01 interdit d'afficher un chiffre venant du modèle. Trois exigences
encadrent l'accès au modèle, indépendamment du fournisseur retenu : un seul
point d'accès dans le code (IAG-08), la possibilité de couper l'IA sans
arrêter l'application (IAG-06), un journal de coût avec plafond mensuel
(IAG-05).

## Décision

Un seul fournisseur au départ, derrière une interface unique du module
Assistance. **Le choix du fournisseur est secondaire et reste ouvert** : ce qui
est décidé ici, c'est la forme de l'accès.

Le point d'accès unique porte quatre responsabilités, non négociables :

1. **Anonymisation avant envoi** — noms de personnes et de clients remplacés par des codes, notes comprises, avec un test automatique sur chaque requête (FR-038).
2. **Journal et plafond** — chaque appel journalisé avec son coût ; au-delà du plafond mensuel, l'IA s'arrête et l'application continue (FR-039).
3. **Interrupteur** — l'IA se coupe par configuration, et la recette est complète dans cet état (FR-040).
4. **Aucun chiffre du modèle** — les valeurs sont insérées par l'application après génération, et testées (FR-036).

## Conséquences

**Favorables.** Changer de fournisseur ne touche qu'une implémentation. Les
quatre garanties ci-dessus se testent une fois, au point d'accès, et non à
chaque appelant.

**Défavorables.** Une interface commune nivelle les capacités : les
particularités d'un fournisseur ne seront pas exploitées. Au périmètre du
prototype — rédiger une synthèse — c'est sans conséquence.

**À tenir.** L'anonymisation est la garantie la plus fragile, parce qu'elle
porte sur du texte libre : les notes (FR-010) peuvent contenir un nom de client
que la table de correspondance ne connaît pas. Le test automatique sur chaque
requête est la seule parade (R-05), et il doit porter sur la requête complète,
pas sur les seuls champs structurés.

## Alternatives écartées

| Alternative | Raison du rejet |
| --- | --- |
| Plusieurs fournisseurs dès le prototype | Multiplierait les points où l'anonymisation et le plafond doivent être garantis, sans répondre à PT-07. |
| Appels au modèle depuis plusieurs modules | Contredit IAG-08 et rendrait l'interrupteur IAG-06 invérifiable. |
