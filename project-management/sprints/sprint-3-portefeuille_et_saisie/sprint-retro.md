# Rétrospective du sprint 3 — portefeuille et saisie

Format Starfish. Rétrospective du 26/12/2026, après la revue.

## La question posée d'avance : la règle « maquette avant code » est-elle tenable ?

Le Product Owner l'a imposée **pendant** le sprint, après avoir vu quatre écrans nés sans
référence. La question de cette rétrospective est de savoir si elle tiendra au sprint 4, ou si
elle rejoindra les actions non faites.

**Trois signes qu'elle tiendra.** Elle est inscrite dans `docs/04` avant tout code. Elle est
tenue par une porte en CI, `check-mockup-coverage.php`, et non par la mémoire. Et le backlog a
déjà été audité : **cinq stories sont bloquées** faute de maquette (US-021, US-024, US-026,
US-027, US-031).

**Un signe qu'elle pourrait céder.** La porte vérifie qu'un fichier existe. Elle ne vérifie ni
que la maquette correspond à la conception fonctionnelle, ni que le code correspond à la
maquette. `US-009` nommait la bonne maquette et a quand même été codée contre une autre : la
porte d'aujourd'hui n'aurait rien vu.

## Continuer

- **Faire auditer ma décomposition par les workers.** Quatre écarts entre mes fiches et leurs
  stories ont été trouvés, **trois par les workers** : un chemin d'API faux, un index omis, un
  « rechargement complet » là où la story exige l'inverse. J'ai trouvé le quatrième avant
  lancement — une couche API entièrement absente d'`US-011` — parce que je leur demande
  désormais de relire les critères par couche.
- **Faire rapporter les mutations qui ne prouvent rien.** Chaque worker en a déclaré au moins
  une. Celle d'`US-012` a révélé un mécanisme que je n'avais pas anticipé : retirer la porte
  dans `PortfolioService::project()` ne casse rien, parce qu'une seconde porte refuse de toute
  façon. La défense en profondeur masque la mutation — ce n'est pas un test faible.
- **Prouver la confidentialité plutôt que l'affirmer.** `US-013` vérifie par
  `information_schema` que la table `absences` n'a que trois colonnes, et que sept absents
  hors périmètre n'apparaissent ni à l'écran, ni dans l'API, ni dans les 404.
- **Isoler les audits dans des piles jetables.** Trois audits en parallèle, aucune interférence
  avec la pile de travail.

## Faire plus

- **Mesurer avant de conclure.** Trois constats d'audit ont failli être écrits à tort à partir
  de greps trop étroits, et un quatrième l'a été : j'ai annoncé 8 scénarios Gherkin par story
  là où il y en a 5. La recette qui marche : recompter depuis les fichiers, par script.
- **Faire vérifier une décision par celui qui n'y a pas intérêt.** Les maquetteurs n'avaient
  pas le droit de lire `templates/`, `src/Web/` ni `app.css`, et un troisième agent a fait la
  comparaison sans voir leur raisonnement. Sans cette séparation, les 49 écarts n'auraient
  rien valu.
- **Écrire ce qui n'a pas été vérifié, avant les scores.** Les quatre rapports d'audit le
  font. C'est ce qui a permis de voir qu'aucun des trois audits UI/UX ne s'était connecté en
  chef de projet.

## Faire moins

- **Lancer des agents en parallèle sur des ports voisins de `localhost`.** Les cookies de
  session y sont partagés entre les ports : mes trois audits se sont écrasés mutuellement et
  ont tous fini par juger depuis le compte du directeur. Leur donner des piles distinctes ne
  suffisait pas, il fallait des domaines distincts.
- **Modifier `assets/styles/app.css` sans recompiler.** Six tests Panther ont échoué après la
  fusion de la vague 2, par ma faute : j'avais résolu des conflits dans ce fichier sans relancer
  `asset-map:compile`. J'avais mis cette mise en garde dans les deux briefs, et ne me la suis
  pas appliquée.

## Arrêter

- **Reporter les actions de rétrospective d'un sprint à l'autre.** **Deux sur six** ont été
  traitées. Trois traînent depuis le sprint 2 — `CHANGELOG.md`, le détail de calcul par
  l'API, la pyramide des tests — et deux reviennent telles quelles dans le plan d'action de
  l'audit de ce sprint. Une action écrite trois fois et jamais faite n'est pas une action,
  c'est un aveu.
- **Laisser `project-management/architecture/api.md` vivre à côté de la vérité.** Non touché
  de tout le sprint : **26 routes réelles, 28 citées**. Une documentation fausse est pire
  qu'une absente, et c'était déjà la conclusion du sprint 2.
- **Annoncer un nombre sans l'avoir compté.** Cette fois : 8 scénarios au lieu de 5, 33 tâches
  au lieu de 34, et dix-neuf décisions datées du 27/12 alors que nous sommes le 26 — repérées
  par un worker, pas par moi.

## Commencer

- **Faire vérifier par la porte que le code correspond à la maquette**, et pas seulement que
  la maquette existe. C'est le seul changement qui aurait empêché `US-009` d'être codée contre
  la mauvaise référence. Piste : la fiche de tâche nomme la maquette, et un test d'écran
  compare au moins une propriété mesurable — l'ordre des colonnes, par exemple.
- **Trancher la pyramide des tests au sprint 4, sans la reporter une quatrième fois.** Deux
  issues seulement : rééquilibrer vers l'unitaire, ou amender `docs/05` avec la raison. L'écart
  s'est creusé de 25 % à **18,7 %** d'unitaires pendant qu'on en discutait.
- **Créer `CHANGELOG.md` en première tâche du sprint 4.** Trois sprints livrés sans journal des
  changements, trois rétrospectives qui le demandent. Le mettre en première tâche est la seule
  façon de ne pas le reporter encore.
- **Fermer les deux dettes du sprint 2 avant d'ouvrir de nouvelles stories** : le détail de
  calcul par l'API (`US-006`) et la table de correspondance (`US-004`). Deux stories comptées
  comme livrées ne satisfont pas leur définition de terminé.
- **Ajouter l'index `(projet_id, date_prevue)` d'`US-012`.** Exigé par le critère de
  persistance, absent parce que ma consigne « aucune migration nécessaire » était fausse. Un
  worker l'a respectée et a déclaré le manque ; l'autre est passé outre et a ajouté le sien. Le
  second a mieux servi le projet.
- **Faire une vraie démonstration au Product Owner.** Trois sprints livrés, aucune revue n'a
  montré l'application à qui la commande. Les audits ouvrent les écrans par agents interposés,
  en mode développement, depuis un seul compte.

## Les six actions, par ordre

| # | Action | Mesurable par |
| --- | --- | --- |
| 1 | `CHANGELOG.md`, première tâche du sprint 4 | Le fichier existe, format Keep a Changelog |
| 2 | Trancher la pyramide : rééquilibrer ou amender `docs/05` | L'un ou l'autre, daté |
| 3 | Détail de calcul par l'API, test ignoré supprimé | `ChannelParityTest` sans `markTestSkipped` |
| 4 | Index `(projet_id, date_prevue)` | Migration appliquée, test de persistance |
| 5 | `api.md` à jour ou supprimé | 26 routes citées, ou le fichier n'existe plus |
| 6 | La porte compare le code à la maquette, pas seulement son existence | Un écran codé contre la mauvaise maquette échoue en CI |

Les actions 1, 2, 3 et 5 sont **reportées du sprint 2**. Si elles le sont encore au sprint 5,
la question ne portera plus sur elles mais sur la valeur de cette rétrospective.
