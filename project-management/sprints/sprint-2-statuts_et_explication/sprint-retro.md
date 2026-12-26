# Sprint 2 — Rétrospective

Format Starfish, comme au sprint 1.

## La question posée d'avance : les 24 points tenaient-ils ?

Oui, et sans marge visible : 24 sur 24, 34 tâches sur 34. Mais la mesure ne dit rien
d'utile. Les 121 heures estimées se sont exécutées sur deux jours calendaires par des
workers parallèles ; la vélocité en points par jour reste aussi dénuée de sens qu'au
sprint 1. Ce que ce sprint mesure vraiment, c'est la **qualité de la décomposition**,
et là le verdict est plus dur : une story sur cinq est terminée au regard de mes
fiches et pas de ses critères.

## Continuer

- **Les tests des règles de calcul avant leur code.** `US-007` a écrit ses tests contre
  `data/resultats_attendus.json` d'abord, et la phase rouge a été *constatée* : sur 23
  tests, 19 en erreur de classe absente mais **3 en échec sur une assertion fausse**.
  C'est la différence entre un rouge qui prouve quelque chose et un rouge qui dit juste
  qu'un fichier manque.
- **Prouver les droits par mutation.** Quatre tâches l'ont fait. Un test de droits qui
  reste vert quand on retire la porte ne protège rien, et M6b le rappelle.
- **Déclarer une mutation non probante plutôt que la compter.** Le worker de `US-004`
  a reconnu que sa mutation K cassait toute correspondance exacte, donc ne prouvait pas
  la priorité de l'exact sur le normalisé.
- **Séquencer les stories qui touchent le même fichier.** `US-007` et `US-006` visaient
  toutes deux `templates/acces/projet.html.twig` ; les séquencer a évité le conflit
  add/add subi à la fusion de la PR #2.

## Faire plus

- **Mesurer avant de conclure.** Trois constats d'audit ont failli être écrits à tort
  depuis des greps trop étroits : la limitation des tentatives (`login_throttling` dans
  `security.yaml`), la journalisation de sécurité (`AccessJournal`, 22 lignes réellement
  écrites dans `journal_acces`), le `sleep()` dans les tests (un `MockClock` injecté,
  exactement ce que la règle 07 demande). Chacun n'a été évité que par une vérification.
- **Fermer les garde-fous plutôt que les décrire.** Quatre fois ce sprint, un critère
  tenait pour acquis ce que rien ne vérifiait : la parité des canaux, le coût journalier
  masqué, les droits sans leurs mutations, le contrat OpenAPI. Chaque fermeture a trouvé
  un vrai défaut — dont deux violations RFC 9457 et une stack trace exposée.

## Faire moins

- **Annoncer un chiffre avant de le compter.** « 33 tâches » puis une 34ᵉ ajoutée,
  « 8 scénarios Gherkin » quand il y en a 5, une répartition par type fausse de 9/4 au
  lieu de 10/3. Chaque fois le chiffre était à portée de `grep`.
- **Conclure d'un symptôme sans lire la cause.** Les tests Panther passaient seuls et
  échouaient en suite : j'ai supposé le limiteur de tentatives, ajouté un vidage de
  pool, relancé — toujours rouge. La vraie cause était `PANTHER_APP_ENV`, trouvée en
  lisant la source de Panther.

## Arrêter

- **Lancer deux mesures de couverture en parallèle.** Mes deux premières exécutions se
  sont chevauchées sur la même base de test et les mêmes fichiers de couverture, et ont
  produit 39 puis 47 échecs qui n'existent pas. Les deux résultats se contredisaient
  entre eux, ce qu'un vrai défaut n'aurait pas fait. Une seule à la fois, et vérifier
  qu'aucun `phpunit` ne tourne avant de lancer.
- **Écrire des fiches de tâches sans relire les critères d'acceptation.** `US-004` en
  est la preuve : six tâches écrites, la moitié de la story oubliée, et la porte
  Sprint Ready à **100/100** sans rien voir — elle vérifie « au moins une tâche par
  story », jamais que les tâches couvrent les critères.

## Commencer

- **Faire vérifier par la porte Sprint Ready que chaque critère d'acceptation est
  couvert par au moins une tâche.** C'est le seul changement de ce sprint qui aurait
  empêché le défaut le plus coûteux. Aujourd'hui la porte compte les tâches ; elle doit
  les rattacher aux critères.
- **Exposer le détail de calcul par l'API** et supprimer le test ignoré. C'est la
  dernière chose qui sépare `US-006` de sa définition de terminé.
- **Créer `CHANGELOG.md`** au format Keep a Changelog, comme l'exige la règle 10. Deux
  sprints livrés sans journal des changements.
- **Trancher la pyramide des tests** : rééquilibrer vers l'unitaire, ou inscrire l'écart
  et sa raison dans `docs/05`. Aujourd'hui 25 % d'unitaires contre les ~70 % de la règle
  07, et 55 % d'intégration contre ~20 %. L'inversion s'explique — les droits se prouvent
  à la frontière HTTP, la parité écran/API ne se teste pas autrement — mais une règle
  énoncée et non suivie doit être amendée, pas ignorée.
- **Mettre `project-management/architecture/api.md` à jour**, ou le supprimer. Quatre
  divergences recensées : une documentation fausse est pire qu'une absente.
- **Faire passer `Tools/` sous PHPStan.** La configuration ne scanne que `src` et
  `tests` ; `Tools/veille/analyse.php` produit 113 erreurs au niveau maximal, donc le
  code de la veille des versions échappe entièrement au contrôle qui protège le reste.
