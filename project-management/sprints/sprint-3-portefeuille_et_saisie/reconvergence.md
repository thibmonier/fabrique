# Reconvergence des 48 écarts de maquette

Date : 26/12/2026. Base : `ecarts-maquettes.md` (48 écarts) et `ecarts-arbitrage.md` (piles A, B, C, D).

## 1. Le test appliqué

Il découle de tes deux phrases, et non d'un arbitrage de ma part :

> « les maquettes validées avant la création des lignes de code ont été validées, leur contenu doit
> revenir dans le fonctionnel, pour les maquettes post validation, c'est la méthode préconisée qui
> fait référence et donc les spécifications doivent être modifiées en conséquences »

> « lorsque le code produit une page partiellement, on puisse retrouver les éléments présents même
> si la page n'est pas terminée »

D'où trois règles de décision :

| Situation | Décision | Qui change |
| --- | --- | --- |
| La maquette rétroactive **remplace** un élément validé le 24/12 | Le validé l'emporte | La maquette rétroactive, ou le code |
| La maquette rétroactive **devance** le code sans rien remplacer | Page partielle acceptable | La spécification adopte, le code suit plus tard |
| La spécification demande, le code ne suit pas | Le code suit | Le code |

**La troisième règle n'a jamais produit de perte** : aucun élément n'a été retiré d'une maquette au
motif que le code ne l'avait pas. C'est le point sur lequel mon premier tri se trompait.

## 2. Ce qui est fermé

### Dans la spécification (le contenu validé revient dans le fonctionnel)

| Écart | Où c'est désormais écrit |
| --- | --- |
| L3 | `docs/01` PRJ-01 énumère les onze colonnes et leur ordre ; US-009 les détaille |
| L4 | US-009 : marge à terminaison, marge vendue dessous |
| L5 | US-009 : colonne « 8 semaines », mini-courbe avec le budget vendu en pointillé |
| L6 | US-009 : chef de projet, type de contrat dessous |
| L11 | US-009 : cellules numériques nues, unité dans l'en-tête |
| E3 | US-012 : montant du contrat, CA produit, facturé, reste à facturer |
| R1 | US-011 : liste fermée de lots, préremplissage, total |
| R3 | US-010 : les quatre cartes, dont Facturé et Avancement |
| R4 | US-010 : graphiques, staffing, échéancier, calcul, notes, bouton de point |
| E4, E10, S2 | `docs/04` : le motif d'en-tête de la fiche vaut pour tout sous-écran d'un projet |
| C4 | `docs/04` : la déconnexion fait partie du cadre, qu'aucune maquette ne porte |
| S1, R11 | `docs/04` : le parent du fil d'Ariane est l'entrée de menu dont l'écran dépend |
| S11 | `docs/04` : « aucune ligne » veut dire aucune donnée ; un besoin déclaré est une donnée |

### Dans le code

| Écart | Correction | Preuve |
| --- | --- | --- |
| C1 | L'entrée « Imports » devient conditionnée par `import.run` | Rouge constaté : le chef de projet en voyait 1, la règle en veut 0 |
| S1 | Fil d'Ariane sur `/staffing/{id}` | Rouge constaté : aucun fil d'Ariane |
| R11 | Le parent de la fiche passe d'« Accueil » à « Projets » | Rouge constaté : `'Accueil'` contre `'Projets'` |
| S11 | Plus d'en-tête « Personne » au-dessus de rien, ni lignes Ferme/Provisoire vides | Rouge constaté sur la suite complète |
| S8 | En-tête de semaine « S3 » et non « S03 » | Rouge constaté : `S0318/01` |

L'échéancier, lui, passait déjà le test du fil d'Ariane : la preuve que le test n'est pas complaisant.

### Dans les maquettes rétroactives

| Écart | Ce qui est retiré | Motif |
| --- | --- | --- |
| L2 | « Un projet dépasse son budget de plus de 10 % » → « Les 4 projets actifs » | Le 24/12 titre ses cartes-tableaux descriptivement |
| E2 | « Une échéance de 14 400 € attend sa facture depuis 8 jours » → « Échéancier » | Idem |
| R12 | « La saisie sur la recette ajoute 14,5 jours de reste à faire » → « Reste à faire par lot » | Idem |
| L10 | Le sous-titre « Camille Roux · 4 projets actifs · le plus dérivant en premier » | Aucun antécédent au 24/12 |

Six fichiers touchés : les trois écrans en clair et en sombre.

### Déjà corrigés avant ce relevé

C2 (mention d'origine des données), S12 (couleur du besoin non couvert), L1 (ligne cliquable).

## 3. Ce qui reste du travail, spécifié et routé

Une page partielle est acceptable : ces écarts ne sont **pas** des défauts, ce sont des cibles écrites.

| Écart | Travail | Story |
| --- | --- | --- |
| L3, L4, L6, L11 | Six colonnes à ajouter à la liste | US-009, sprint 4 |
| L5 | Colonne « 8 semaines » | US-009 — **faisabilité non établie** : l'historique hebdomadaire de l'atterrissage n'existe ni dans `docs/03` ni dans US-007 |
| E3 | Montant du contrat sur l'échéancier | US-012 |
| R1 | Lots en liste fermée, préremplissage, total | US-011 |
| R3 | Cartes Facturé et Avancement | US-010 |
| R4 | Graphiques, échéancier, calcul, notes, bouton de point sur la fiche | US-012, US-017, US-018, US-021 |
| E1 | L'alerte nomme l'échéance et porte son lien | US-012 |

**Conséquence à connaître** : US-009, US-010, US-011, US-012 et US-013 sont `done`, et leurs critères
d'interface sont désormais plus larges que ce que les sprints 1 et 3 ont livré. Leur définition de
terminé n'est plus satisfaite. C'est la conséquence directe de ta règle, et elle est voulue : le
contenu validé fait autorité même quand une story a été fermée sans lui.

## 4. Ce qui attend ta décision

| Écart | Question |
| --- | --- |
| E6, S9, C3 | `/echeancier` et `/staffing` méritent-ils une page d'index et une entrée de menu ? `docs/01` dit des maquettes qui les portent qu'elles « ne sont pas développées dans le prototype ». Les trois se décident ensemble, et les parents de fil d'Ariane que je viens d'écrire en dépendent |
| S5 | Le besoin non couvert s'affiche-t-il par profil (maquette validée et `docs/02`) ou agrégé par semaine (code) ? |
| S4 | Le graphique ferme / provisoire / besoin est validé **sur la fiche**. Doit-il aussi figurer sur `/staffing/{id}` ? |
| L4 | « Marge finale » (maquette validée) ou « Marge à terminaison » (`docs/02`) ? Signalé, non tranché, comme l'exige le CLAUDE.md |

## 5. Un constat du relevé précédent qui ne tient pas

**L8** affirmait : « Le code doit soumettre vers la liste, pas vers `/accueil` ». Vérifié : la recherche
du cadre commun soumet bien vers `/accueil`, **où elle fonctionne** — `PortfolioSearchTest` le prouve
par cinq tests (filtre sur le nom, sur le client, respect des droits, totaux, recherche vide). Le
portefeuille de l'accueil *est* la vue filtrée. Rien n'est à corriger ; changer la cible casserait
cinq tests verts pour un comportement qu'aucun texte ne demande.

Reste une vraie question de confort, qui n'est pas un défaut : atterrir sur `/projets`, qui porte les
onze colonnes et l'état « recherche sans résultat », serait-il préférable ? C'est une décision, pas
une correction.

## 6. Ce que je n'ai pas vérifié

1. **Les maquettes n'ont pas été rendues**, seulement lues et modifiées en HTML. Les quatre titres
   corrigés ne sont pas relus à l'écran.
2. **Les écarts de la pile B que la spécification adopte** — L7, L9, E5, E7, E8, S3, S6, S7, S10, R2,
   R5, R6, R7, R8, R9, R10 — ne sont pas détaillés un par un dans les stories. Ce sont des
   différences de formulation ou de présentation entre une maquette et un code qui portent déjà
   l'élément ; je les ai laissés comme cibles de maquette, sans les transformer en exigences.
3. **Les contrastes et le clavier** des écrans modifiés ne sont pas remesurés : le fil d'Ariane du
   staffing et l'en-tête « Semaine » sont nouveaux et n'ont pas de test visuel.
