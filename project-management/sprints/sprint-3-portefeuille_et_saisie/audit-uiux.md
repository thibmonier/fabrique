# Audit UI / UX / accessibilité — sprint 3

Étape 4 de l'ordre de travail d'un écran (`docs/04-design-system.md`). Audit du 26/12/2026,
sur les quatre écrans livrés au sprint 3 et sur le cadre commun qu'ils partagent.

| Écran | Route | Story |
| --- | --- | --- |
| Liste des projets | `/projets` | US-009 |
| Échéancier | `/echeancier/{id}` | US-012 |
| Staffing | `/staffing/{id}` | US-013 |
| Saisie du reste à faire | `/projets/{id}` | US-011 |

Trois passes indépendantes, chacune dans son propre worktree et sa propre pile Docker, puis
cette synthèse. Les rapports de détail sont à côté : `audit-a11y.md`, `audit-ux.md`,
`audit-ui.md`.

## 1. Le niveau visé est AA, et il était mal cadré de ma part

J'ai lancé la passe d'accessibilité au niveau **AAA**, repris du gabarit de la commande
d'audit, alors que `docs/04` vise AA.

**Le Product Owner a confirmé AA le 26/12/2026** : le contexte n'est ni un marché public, ni
un public demandant une accessibilité renforcée. C'est donc **la lecture AA qui fait foi**, et
un constat qui ne relève que de AAA est **hors périmètre, non un écart** : le contraste de
texte à 7:1, qui échoue partout en clair de 4,52 à 6,74:1, et les cibles de 44 px, qui ne sont
pas tenues (bascule de thème 36 px, recherche 38 px, liens de tableau 18 à 21 px), sortent du
plan d'action.

La lecture AAA reste au rapport comme information sur ce que coûterait un cran de plus, si le
niveau visé changeait un jour.

## 2. Scores

| Domaine | Score | Lecture |
| --- | --- | --- |
| Accessibilité | **77/100** | AA, le niveau de `docs/04` — **aucun constat bloquant** |
| Accessibilité | 66,5/100 | AAA, hors périmètre depuis la décision du 26/12/2026 |
| UX / ergonomie | **58/100** | Dix heuristiques de Nielsen, 29/50 doublé |
| UI / design system | **62/100** | |
| **Global** | **65,7/100** | Moyenne des trois, accessibilité lue en AA |

Par écran, en accessibilité AAA : échéancier 70, staffing 68, liste 66, saisie 62. La seule
écriture du prototype est l'écran le plus faible des trois audits à la fois.

**Lighthouse n'a pas été lancé** : Node n'est pas dans l'image. Aucun score Lighthouse n'est
donc donné, et aucun n'est estimé. `axe-core` 4.14.1 a été exécuté directement par CDP.

## 3. Problèmes bloquants

| # | Domaine | Écran | Constat mesuré | Remédiation |
| --- | --- | --- | --- | --- |
| U-01 | UX | Saisie | Le lot est un texte libre : « Recete » crée un lot fantôme avec le même message de succès. Reste retenu 153 → 163 j, dérive +14,7 → +17,8 % | Liste fermée des lots du projet, comme le dit le critère « champ nombre par lot » |
| U-02 | UX | Saisie | Après un conflit, le composant adopte la valeur de l'autre comme valeur attendue : revalider écrase (35 j ont remplacé 30 j). Le message ne le dit pas, ressemble à un refus, et demande de « recharger » sans qu'aucune commande ne le permette | Soit le message annonce l'écrasement, soit revalider demande un geste explicite |
| C1 | UX, A11y | Les quatre | L'entrée « Imports » du menu n'a aucune condition de droits, à côté d'une entrée correctement protégée ; `AccessPolicy` donne `ImportData => Grant::None` au chef de projet, donc l'écran refuse | Envelopper l'entrée dans sa condition de droits |

`U-01` a été trouvé par **trois agents indépendants** : le worker qui l'a écrit l'a déclaré
comme raccourci assumé, la comparaison aux maquettes l'a retrouvé sans le savoir, l'audit UX
l'a reproduit avec des chiffres. `C1` est antérieur à ce sprint.

## 4. Problèmes majeurs

### Accessibilité (AA)

| Critère | Constat mesuré | Écran |
| --- | --- | --- |
| 1.4.11 Contraste non textuel | Bordure des champs **1,25 à 1,32:1** en clair, **1,32 à 1,41:1** en sombre (seuil 3:1) | Les quatre |
| 1.4.11 | Thème sélectionné et page courante du menu en sombre ne tiennent qu'à la teinte : **2,81**, **1,92** et **1,29:1** | Cadre commun |
| 1.4.3 Contraste du texte | Texte indicatif de la recherche à **4,38:1** en clair et **3,69:1** en sombre (seuil 4,5) | Cadre commun |
| 1.4.10 Reflow à 400 % | La liste défile horizontalement : **639 px pour 320**. Cause : les `.sr-only` des liens de tri sortent de `.table-scroll`, qui n'est pas positionné | Liste |
| 2.2.6 Avertissement de session | L'enregistrement après perte de session renvoie à `/connexion` sans message, et la saisie est perdue | Saisie |

Les tests de `tests/Panther/` mesurent le **texte réel** à 4,5:1 et le réussissent partout :
ces constats portent sur ce qu'ils ne couvrent pas, et trois sources concordent sur les
bordures — les maquettes (3,19:1), l'audit UI (1,25:1) et l'audit d'accessibilité.

### UX

| # | Constat | Écran |
| --- | --- | --- |
| U-09 | `/echeancier` fait **5 041 px** et `/staffing` **8 179 px**, sans synthèse ni filtre : le seul retard de facturation est dans la quatrième carte | Échéancier, staffing |
| U-07 | Aucun lien ne relie fiche, échéancier et staffing d'un même projet | Les quatre |
| U-03 | La liste ne dit pas pourquoi un projet est orange : TMA catalogue est « À surveiller » avec −0,8 % de dérive | Liste |
| — | La demande « Corriger les jours vendus » n'est pas réalisable par le chef de projet, puisque l'import lui est interdit | Liste, fiche |

### UI

| # | Constat mesuré | Écran |
| --- | --- | --- |
| I-01 | Sous 720 px, le menu latéral s'empile sur **380 à 394 px de haut** ; le titre de page commence à **517 px** (fenêtre 768) et **622 px** (fenêtre 390) | Cadre commun |
| I-02 | À 390 px, la liste déborde : **614 px de contenu pour 390 de fenêtre** | Liste |
| I-03 | Aucune échelle : **9 tailles de police pour 5 documentées**, **18 espacements littéraux** | Tous |
| I-04 | Les pastilles de staffing détournent `--chart-1`, `--chart-3`, `--chart-neutral`, qui ne suivent pas le thème sombre : la bordure « absence » monte à **11,5:1** et passe devant « ferme » à **3,8:1** | Staffing |

## 5. Ce qui est conforme, et qu'il n'y a pas à arbitrer

- **La promesse du thème tient** : une seule couleur en dur dans tout le projet, `%23fff` dans
  l'icône d'onglet de `templates/base.html.twig` ligne 7 — un fichier **mort**, qu'aucun
  gabarit n'étend, reste du squelette Symfony. La recherche a couvert hex, `rgb`, `hsl`,
  `oklch`, `color-mix`, noms CSS et `style=` dans `assets/`, `templates/`, `src/` et
  `config/`, contrôleurs Stimulus compris.
- **Aucun constat bloquant en AA** sur l'accessibilité.
- Le contraste du **texte** passe partout dans les deux thèmes, mesuré de 5,66 à 18,91 par les
  tests d'écran, seuil jamais abaissé.
- Les tableaux portent leurs en-têtes, `aria-sort` est posé sur la colonne triée, le tri
  voyage dans l'adresse.
- La couleur n'est jamais le seul signal sur les statuts : un mot l'accompagne.

## 6. Ce qu'aucune des trois passes n'a vérifié

À lire avant de se fier aux scores.

- **Aucune ne s'est connectée en chef de projet.** Les cookies de session sont partagés entre
  les ports de `localhost` et les piles parallèles se sont écrasées : les trois passes jugent
  depuis le compte du directeur. C'est une conséquence de mon choix de les lancer en parallèle
  sur des ports voisins.
- **Aucun lecteur d'écran réel** : l'arbre d'accessibilité de Chromium seulement, aucune
  annonce écoutée.
- **Aucun Lighthouse**, Node étant absent de l'image.
- **Chromium seul** : ni Firefox, ni Safari, ni tactile.
- Les **états que le jeu fictif ne produit pas** — retard critique, projet sans affectation,
  saisie concurrente, graphique — sont jugés sur le gabarit et le CSS.
- L'expiration de session a été **simulée** en supprimant le cookie, les 20 minutes n'ont pas
  été attendues.
- La pile tournait en **mode développement** : la page d'erreur d'un tri inconnu n'est pas
  celle de production.
- Les mesures à 390 px viennent du **Chromium de la pile**, pas d'un navigateur de bureau.

## 7. Arbitrages de l'audit

Dans l'ordre que fixe la commande d'audit, et tel qu'appliqué ici :

1. **Accessibilité d'abord** — mais au niveau que le projet s'est fixé, AA, et non AAA.
2. **Pas de score Lighthouse inventé** quand l'outil est absent.
3. **UX avant esthétique** : `U-01` et `U-02` passent devant tout le reste.
4. **Le poste de travail est prioritaire** (`docs/04`), donc les constats à 390 px sont
   majeurs et non bloquants — sauf pour le point hebdomadaire et les notes, que `docs/04`
   exige utilisables à cette largeur et qui ne sont pas encore développés.
5. **Cohérence du design system** : les jetons détournés comptent plus que les écarts de
   mise en forme.

## 8. Plan d'action proposé

Aucune correction n'est faite : le Product Owner arbitre chaque ligne. L'ordre proposé :

**1 — bloquants.** Fermer la liste des lots (`U-01`). Trancher le conflit de saisie (`U-02`) :
message explicite, ou geste explicite. Protéger l'entrée « Imports » (`C1`).

**2 — majeurs.** Porter les bordures et les signes non textuels à 3:1 (1.4.11), en créant les
jetons qui manquent plutôt qu'en détournant `--chart-*`. Corriger le reflow à 400 %. Avertir
avant l'expiration de session et ne pas perdre la saisie. Relier les écrans d'un même projet.

**3 — à arbitrer, sans urgence.** L'échelle typographique et d'espacement. Les variantes
sombres des jetons de graphique. Le favicon, absent des écrans livrés.

La question du niveau est tranchée : **AA**, décidé le 26/12/2026. Les constats purement AAA
sortent du plan, ce qui allège la priorité 3 de l'essentiel de son volume.
