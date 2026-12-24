# Sprint 1 — Walking Skeleton

## Objectif

> Importer un fichier de temps, calculer l'atterrissage d'un projet et l'afficher
> sur sa fiche, par l'écran et par l'API, avec les droits des deux profils.

Une seule phrase, un seul flux, mais complet : il traverse Docker, FrankenPHP,
PostgreSQL, le module de calcul, l'API et l'écran. S'il marche, la pile tient.

## Contradiction résolue, et comment

Le gabarit `bear-workflow` impose un *vertical slicing* strict — aucune story
« backend seul » — et un Sprint 1 « Walking Skeleton ». Le `README.md` du projet
prescrit l'inverse comme point de départ : commencer par les calculs, parce que
« commencer par les calculs évite de construire des écrans sur des chiffres
faux ».

**La spécification l'emporte** (règle du `CLAUDE.md`), mais les deux se
réconcilient : le squelette marchant *est* un flux vertical, et il commence par
les calculs. US-005 pose les règles, US-010 les affiche, US-003 les alimente.
Aucune story de ce sprint ne s'arrête au backend.

## Stories sélectionnées

| ID | Titre | Points | Rôle dans le squelette |
| --- | --- | --- | --- |
| US-001 | Socle technique et intégration continue | 5 | L'ossature : Docker, FrankenPHP, PostgreSQL, CI |
| US-003 | Import CSV rejouable, erreurs ligne par ligne | 8 | L'entrée des données |
| US-005 | Calculs d'un projet : atterrissage, dérive, avancement | 5 | Le cœur : PHP pur, sans base ni framework |
| US-008 | Connexion et droits des deux profils, écran et API | 8 | La garantie non négociable du projet |
| US-010 | Fiche projet : vendu, consommé, reste à faire, atterrissage | 5 | La sortie, écran et API |
| | **Total** | **31** | |

## Ordre d'exécution

1. **US-001** — rien ne démarre sans le socle.
2. **US-003** et **US-008** en parallèle : l'import et les droits ne se touchent pas.
3. **US-005** — dès que l'import fournit des données réelles à calculer.
4. **US-010** — en dernier, parce qu'elle affiche le résultat des trois précédentes.

```mermaid
graph LR
    U1["US-001<br/>Socle<br/>5"]
    U3["US-003<br/>Import<br/>8"]
    U8["US-008<br/>Droits<br/>8"]
    U5["US-005<br/>Calculs<br/>5"]
    U10["US-010<br/>Fiche projet<br/>5"]

    U1 --> U3
    U1 --> U8
    U3 --> U5
    U5 --> U10
    U8 --> U10

    style U1 fill:#FCEBE9,stroke:#B3261E
    style U5 fill:#FCEBE9,stroke:#B3261E
```

## Incrément livrable

À la fin du sprint, un chef de projet se connecte, ne voit que ses projets, ouvre
la fiche du projet P001 et y lit un atterrissage de **360 jours** égal à celui de
`data/resultats_attendus.json` — à l'écran et par l'API. Un directeur voit les
douze projets.

## Mesure à faire dans ce sprint, pas après

ADR-03 fait reposer tout l'affichage sur le calcul à la lecture. La cible de
**2 secondes sur 50 personnes, 100 projets et 5 ans** se mesure ici, pendant que
le changement reste bon marché. C'est le point de rupture le plus probable de la
conception.

À vérifier également au démarrage : l'existence d'un Xdebug stable pour PHP 8.6,
nécessaire à la couverture de branches (CT-16, R-16). À défaut, se rabattre sur
la couverture de lignes et le consigner.

## Cérémonies

| Cérémonie | Rythme |
| --- | --- |
| Planification | Au début du sprint |
| Point quotidien | Chaque jour |
| Revue | En fin de sprint, sur l'incrément livrable ci-dessus |
| Rétrospective | Après la revue, format Starfish |

## Rétrospective — format Starfish

À remplir **après** la revue, pas avant :

| Catégorie | Question |
| --- | --- |
| Continuer | Qu'est-ce qui a marché et doit être gardé ? |
| Faire plus | Qu'est-ce qui a aidé et mérite plus de place ? |
| Faire moins | Qu'est-ce qui a coûté plus qu'il n'a rapporté ? |
| Arrêter | Qu'est-ce qui n'a servi à rien ? |
| Commencer | Qu'est-ce qui manque ? |

Première question à poser en rétrospective : **31 points avec la mise en place de
l'infrastructure, était-ce tenable ?** La réponse donne la vélocité réelle, qui
n'est pour l'instant qu'une hypothèse.
