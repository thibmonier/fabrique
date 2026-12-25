# Sprint 1 — Rétrospective

Format Starfish, rempli après la revue.

## La question posée d'avance : 31 points avec l'infrastructure, était-ce tenable ?

**La question ne peut pas recevoir la réponse qu'elle attendait.** Elle visait à
déduire une vélocité d'équipe. Or le sprint a été exécuté par des agents en
parallèle sur quelques heures, pas par des personnes sur dix jours ouvrés.

Les 125 heures estimées à la décomposition n'ont donc **aucune valeur comme
prévision** : ni confirmées, ni infirmées, simplement hors sujet. Le compteur de
points mesure la taille relative du travail, et sur ce plan il reste utile pour
ordonner le backlog. Il ne mesure pas une capacité.

**Conséquence pour le sprint 2 :** ne pas traiter « 31 points livrés » comme une
vélocité. Si des personnes reprennent le développement, la capacité est à
réétablir de zéro.

## Continuer

- **Vérifier soi-même ce qu'un agent rapporte.** Deux rapports contenaient une
  erreur matérielle : l'un annonçait une branche qui ne portait pas le travail —
  la fusion aurait été vide et déclarée réussie — l'autre affirmait un trou de
  tests qui n'existait pas. Dans les deux cas, c'est une commande, pas une
  relecture, qui a tranché.
- **Prouver les droits par mutation.** Neuf mutations appliquées puis annulées,
  chacune cassant des tests : c'est la seule démonstration qui vaille pour du
  code d'autorisation. Une couverture de 100 % ne l'aurait pas remplacée.
- **La spécification avant le code.** Finance, `Shared`, `Web`, la dépendance de
  Pilotage, les seuils : chaque fois `docs/` a bougé d'abord. Les contradictions
  trouvées en l'écrivant ont été signalées, pas tranchées en silence.
- **Mesurer au lieu de supposer.** ADR-03 est passée de pari à fait établi en une
  tâche.

## Faire plus

- **Les tests d'oracle contre un fichier de référence.** `data/resultats_attendus.json`
  a rendu `US-005` vérifiable sans discussion : 12 projets, 10 champs, aucun
  débat sur ce qu'est le bon chiffre. À étendre aux seuils et aux statuts.
- **Les vérifications qui peuvent rouvrir une décision, tôt dans le lot.**
  `TASK-022` aurait pu rouvrir l'architecture ; elle a coûté une tâche et levé
  la plus grosse incertitude du prototype.
- **Dire ce qu'on n'a pas fait.** Le rapport de `US-010` déclare trois manques
  que personne n'aurait détectés autrement. C'est ce qui a permis de les traiter.

## Faire moins

- **Conclure d'un `grep`.** Trois erreurs du sprint en viennent : un seuil de
  scope de jeton lu au mauvais endroit, un « pas de graphique dans la maquette »
  démenti par quatre `<svg>`, un trou de couverture pris pour un trou de tests.
  Un contrôle rapide qui fonde une consigne doit être confirmé avant de servir.
- **Les allers-retours de CI pour cause de configuration.** Trois exécutions
  rouges, toutes dues à une variable d'environnement absente d'une invocation.
  La troisième seulement a traité la cause — deux listes maintenues à la main qui
  divergeaient — au lieu du symptôme.
- **Annoncer un chiffre de contexte à un agent sans le vérifier.** Le brief de
  `US-005` annonçait 288 tests là où sa branche en portait 216. L'agent a eu
  raison de signaler l'écart plutôt que de l'absorber.

## Arrêter

- **Les seuils qu'on ne peut pas atteindre.** 90 % de branches sur `src/Acces`
  était hors de portée : 23 des 24 branches non couvertes sont inatteignables
  par construction. Le seuil n'a pas protégé le code, il a produit un test qui
  appelait une méthode privée par réflexion pour gagner 0,4 point. Un indicateur
  qui pousse à écrire ce genre de test travaille contre son objectif.
- **Traiter « conforme à la maquette » comme un critère binaire** sur un
  incrément. Les maquettes décrivent le produit fini ; un lot intermédiaire ne
  peut pas leur être conforme. Le critère doit porter sur les éléments que la
  story livre, pas sur la page entière.

## Commencer

> **Suivi au 25/12/2026.** Les quatre actions sont traitées. Panther est installé et
> trois tests pilotent un vrai navigateur (`2ce88cc`). Les PR #2 et #3 ont été relues
> par une personne avant leur fusion. Le trou de données ne répond plus 500 : un coût
> journalier manquant est une alerte (`a6fb1ce`, `docs/02`). L'index de lecture sur
> `temps` existe, et sa mesure au volume de référence est ci-dessous.
>
> | Mesure ADR-03 | Sans index | Avec index |
> | --- | --- | --- |
> | `GET /api/projets/{id}` p50 | 7,4 ms | 5,5 ms |
> | p95 | 12,0 ms | 9,1 ms |
> | Faits + calcul, p50 | 2,8 ms | 1,7 ms |
> | 100 projets à la suite | 277,3 ms | 184,0 ms |
>
> Mesures uniques, sur une seule machine : à lire comme un ordre de grandeur, pas
> comme une métrologie. Sur le jeu fictif, PostgreSQL balaie la table et n'utilise
> aucun index : c'est son choix correct au vu du volume.

- **Installer Panther**, ou renoncer à écrire « tests de navigateur ». Aujourd'hui
  ces tests utilisent BrowserKit : ils ne rendent pas le CSS, n'exécutent aucun
  JavaScript et ne pressent aucune touche. L'accessibilité au clavier, exigée par
  la définition de terminé, n'est donc vérifiée par aucun test.
- **Faire relire le code par un humain avant la fusion.** La règle 09 l'exige, la
  définition de terminé en fait un critère requis, et aucune des deux PR n'en a eu.
- **Indexer `temps.projet_id`.** Rien ne presse à 26 000 lignes, mais c'est le
  premier point de rupture connu de l'architecture de lecture.
- **Décider du traitement des trous de données.** Un profil sans coût journalier
  répond 500. La règle 24 demande de traiter les données manquantes.
