# Sprint 1 — Revue

| | |
| --- | --- |
| Sprint | `sprint-1-walking_skeleton` |
| Période | 24/12/2026 → 07/01/2027 |
| Engagement | 31 points, 5 stories, 37 tâches |
| Livré | **31 points, 5 stories, 37 tâches** |

## L'objectif est atteint, et démontrable

> « Importer un fichier de temps, calculer l'atterrissage d'un projet et l'afficher
> sur sa fiche, par l'écran et par l'API, avec les droits des deux profils. »

Chaque maillon existe et est éprouvé par un test. La chaîne complète part d'un
dépôt vierge : l'image se construit, la base se crée, les migrations passent, le
jeu fictif se charge, un export CSV s'importe par les interfaces d'écriture des
modules, les deux profils se connectent, et la fiche de `P001` affiche
320 j vendus, 214 consommés, 146 restants et 360 j d'atterrissage, avec une
dérive de +12,5 %.

Le point le plus important n'est pas que l'écran s'affiche, mais **par où il
passe** : `ProjectSheetService` et l'API appellent le même
`ProjectIndicatorsService`, qui appelle le même `src/Pilotage`. Le contrôleur ne
contient aucune arithmétique et le gabarit n'a que des formats de date. La règle
« une règle de calcul vit à un seul endroit » est un fait vérifié, pas une
intention.

## Stories

| Story | Points | Ce qu'elle apporte |
| --- | --- | --- |
| `US-001` | 8 | Socle Docker, FrankenPHP, PHP 8.6, PostgreSQL, CI à 13 étapes, jeu fictif |
| `US-003` | 8 | Import CSV rejouable, ligne à ligne, sans doublon |
| `US-008` | 8 | Connexion des deux profils, droits décidés à un seul endroit |
| `US-005` | 5 | Atterrissage, dérive, avancement, marges, en PHP pur |
| `US-010` | 5 | Fiche projet, écran et API par le même service |

## Mesures

```
OK (436 tests, 2083 assertions)
Couverture des lignes            : 97.93 %   (seuil 90 %)
Couverture branches src/Pilotage : 94.44 %   (seuil 90 %)
Couverture branches src/Acces    : 89.96 %   (seuil 85 %)
PER-CS 3.0 : 0 fichier sur 165
PHPStan niveau maximal, sans liste tolérée : aucune erreur
Deptrac : 0 violation, 0 dépendance non couverte
```

## Décisions prises pendant le sprint

| Décision | Fondée sur |
| --- | --- |
| **ADR-03 confirmée** : calcul à la lecture, rien de stocké | Mesure : 7,7 ms au p50, 12,3 ms au p95, contre 2 000 ms de cible, sur 50 personnes, 100 projets, 260 semaines |
| **ADR-06** : Symfony UX Chart.js | Monolithe Symfony, pas de dépendance JavaScript propre |
| **ADR-08** : veille des versions sans outil externe | `composer audit`, `npm audit`, image Docker ; Renovate reste candidat pour la cible |
| **ADR-09** : CSS natif, pas de framework | Fidélité aux maquettes, `design/theme.css` comme source |
| **Finance devient le huitième module** | `docs/03` le nommait, `docs/05` ne lui donnait pas de propriétaire |
| **`Shared` et `Web` actés comme couches techniques** | Elles existaient dans le code sans exister dans la spécification |
| **Pilotage ne dépend que de `Partagé`** | Le tableau des modules contredisait la règle « PHP pur » |
| **Seuil de branches de `src/Acces` à 85 %** | Plafond mécanique des `match` exhaustifs, mesuré |

## Ce qui n'est pas livré, et pourquoi

- **Trois types de fichiers importables sur treize.** Suffisant pour le squelette ;
  `reste_a_faire.csv` manquera à d'autres stories.
- **Trois champs sur treize** de `data/resultats_attendus.json` ne sont pas
  calculés : seuils, santé et retard de facturation relèvent de `US-007` et
  `US-012`.
- **Les blocs `portefeuille`, `staffing` et `facturation`** de ce même fichier
  relèvent de `US-013` et `US-027`.
- **Aucun dashboard**, aucun point hebdomadaire, aucun graphique : lots suivants.

## Écarts à la définition de terminé, déclarés

1. **« Écran conforme à la maquette » n'est pas tenu pour `US-010`, et ne peut
   pas l'être.** La maquette décrit l'écran du produit fini : ses quatre cartes
   sont Atterrissage, Marge à terminaison, Facturé et Avancement, là où `US-010`
   et `PRJ-02` demandent vendu, consommé, reste et atterrissage. Trois sur quatre
   diffèrent. La spécification l'emporte, donc elle a été suivie.
2. **« Utilisable au clavier » n'est vérifié que par lecture du balisage** :
   Panther n'est pas installé, les tests dits « de navigateur » utilisent
   BrowserKit.
3. **La phase rouge du TDD n'a pas été observée sur `US-010`** : les tests ont
   été écrits avant le code mais lancés après. La règle 07 n'est pas respectée
   sur cette story. Elle l'est sur `US-005`, où l'échec initial est consigné.
4. **Aucune revue de code humaine** n'a eu lieu avant la fusion de la PR #1.

## Questions ouvertes pour le Product Owner

1. ~~**La maquette ou la story ?**~~ **Tranché :** le contenu décrit par la
   spécification prime sur la maquette. L'écran livré est donc conforme à ce qui
   était demandé, et les maquettes décrivent l'état cible. Le critère « conforme
   à la maquette » de la définition de terminé porte sur la mise en forme — mise
   en page, jetons, thèmes — et non sur la liste des éléments, que la story fixe.
2. **`US-006` a été partiellement absorbée.** Marges et chiffre d'affaires sont
   calculés et testés, alors qu'ils lui appartiennent. À réduire ou à requalifier.
3. **Le « non calculable » étendu aux marges** est une lecture de `docs/02`, qui
   ne nommait que la dérive. Inscrit dans la spécification, à valider.
4. **Un trou de données répond 500** : un profil sans coût journalier lève une
   exception plutôt que de valoriser à zéro. Le choix est défendable, le code
   HTTP ne l'est pas.
5. **« Cheffe de projet »** dans la maquette, « Chef de projet » à l'écran :
   l'application rend l'intitulé du rôle, la maquette accorde au genre.
