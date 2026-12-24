# Synthèse de la phase d'analyse

> `/bear-workflow:plan --research`, track Enterprise.
> Méthode : dérivation de la spécification existante (`docs/01` à `docs/06`),
> et non nouvel entretien. Aucune donnée ni aucun chiffre ajouté.

## Pourquoi cette phase a été courte

Le cas prévu par le track Enterprise est un projet dont le problème et le
périmètre restent à établir. Ce n'est pas celui-ci : `docs/01` énonce déjà le
problème, les utilisateurs et leurs droits, les écrans, 40 exigences
référencées, les exclusions, et une décision de fin de prototype conditionnée
à deux tests précis. Reposer les questions de découverte aurait produit un
document concurrent de la spécification, ce que la règle 3 interdit.

L'analyse a donc consisté à extraire ce qui était épars — contraintes,
risques, décisions ouvertes — et non à redécouvrir ce qui était écrit.

## Ce que le prototype doit prouver

| Réf. | Question | Signal positif | Portée |
| --- | --- | --- | --- |
| PT-04 | Le point hebdomadaire est-il rapide à remplir ? | Moins de 10 minutes au second essai | **Décisif** |
| PT-05 | L'accueil fait-il ressortir les bons sujets ? | Les 3 projets rouges trouvés en moins d'une minute | **Décisif** |
| PT-06 | La pile technique tient-elle ensemble ? | Tous les écrans passent par l'API, sans extension bloquante | Dans ce dépôt |
| PT-07 | L'IA fait-elle gagner du temps ? | Au moins 7 synthèses sur 10 gardées avec des retouches mineures | Dans ce dépôt |
| PT-08 | Quel effort demande l'outil complet ? | Lot suivant estimé à partir de mesures | Dans ce dépôt |

PT-01 à PT-03 portent sur des données réelles : hors de ce dépôt, et soumis à
l'accord de l'organisation concernée.

**Le point le plus important de cette analyse** : la décision de poursuivre ne
dépend que de PT-04 et PT-05, et la spécification avertit elle-même qu'un
essai mené par l'auteur seul ne suffit pas à les conclure. Tout le reste —
pile, IA, qualité du code — peut être parfait sans que la question posée soit
tranchée. C'est le risque R-01, et c'est le seul dont la parade n'est pas
technique : il faut de vrais utilisateurs.

## Résultats

| Document | Contenu |
| --- | --- |
| `constraints.md` | 40 contraintes classées : techniques, performance et volume, protection des données, périmètre et méthode, ressources. Chacune référencée à sa source. |
| `risks-opportunities.md` | 17 risques avec leur parade déjà prévue par la spécification, 5 opportunités tirées de `docs/06`. |
| `technical-options.md` | La pile arrêtée, les 7 ADR à rédiger avant de coder, et la grille de comparaison d'ADR-06. |

## Constats

1. **La plupart des risques ont déjà leur parade dans la spécification.** R-04 (chiffres divergents), R-05 (fuite de noms vers l'IA), R-08 (doublons d'import), R-10 (rouge masqué), R-12 (droits permissifs dans l'API) sont tous couverts par une exigence existante. L'enjeu n'est pas de les prévoir, il est de les tester.

2. **Une seule décision technique est vraiment ouverte : ADR-06**, la bibliothèque de graphiques. Les six autres ADR ont une position de départ que rien dans l'analyse ne contredit ; ils restent à rédiger, mais pour acter et motiver, non pour choisir.

3. **ADR-03 est la décision la plus exposée.** Calculer à la lecture est sain tant que la cible de 2 secondes tient sur le volume de référence. ACC-10 impose un recalcul à chaque import ou saisie : c'est à mesurer tôt, pas à supposer.

4. **Deux exigences d'interface pèsent sur le choix de bibliothèque plus qu'il n'y paraît** : graphiques en clair forcé sous thème sombre (DES-03) et export en clair (DES-05). Ce ne sont pas des réglages courants.

## Ce qui n'a pas été fait, et pourquoi

| Attendu du track | Statut | Raison |
| --- | --- | --- |
| Étude de marché, concurrents, tendances | **Non fait** | `docs/01` place « Étudier un outil du marché » dans la seule branche *Arrêter* de la décision de fin de prototype. Hors périmètre tant que PT-04 et PT-05 ne sont pas négatifs (règle 4). Nommer des produits réels heurterait aussi la règle 1. |
| Questions de découverte métier | **Non posées** | Déjà répondues par `docs/01`. |
| Estimation d'effort et de coût | **Non faite** | PT-08 prévoit de les mesurer par récit pendant l'implémentation, pas de les prévoir ici. |
| Recherche technique via Context7 | **Non faite** | Le serveur MCP Context7 n'est pas configuré dans cette session. |

## Suite

La phase d'analyse est terminée. L'ordre canonique du track Enterprise est
PRD, puis spécification technique, puis backlog :

```
/bear-workflow:plan --only=prd
```

Le PRD devra **dériver** de `docs/01` et non le reformuler : les `FR-xxx` ont
vocation à se rattacher aux références existantes (PRJ, ACC, IAG, DES, INT,
API, DAS), pour que la traçabilité des user stories remonte jusqu'à la
spécification et non jusqu'à un document intermédiaire.
