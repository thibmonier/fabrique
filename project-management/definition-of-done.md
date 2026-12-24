# Definition of Done

Une story n'est terminée que si **chaque** ligne ci-dessous est vraie. Cette liste
reprend la « Définition de terminé » du `CLAUDE.md` du projet et la complète par
les règles 04, 05, 07 et 11.

## Code

| Critère | Vérification |
| --- | --- |
| Revue approuvée | Pull request relue, CI verte, squash merge (règle 09) |
| Style PER-CS 3.0 | `php-cs-fixer` au vert, exécuté dans Docker |
| PHPStan au niveau maximal | Aucune erreur, **aucune liste d'erreurs tolérées** |
| SOLID | Méthodes < 10 lignes (limite 20), classes ≤ 200 lignes, ≤ 4 paramètres (règles 04, 05) |
| Dépendances entre modules | Le contrôle passe : un module n'écrit jamais dans les tables d'un autre |
| Une règle à un seul endroit | Écrans, API et exports appellent la même règle (NFR-010) |
| Langues | Code, commentaires et commits en anglais ; interface, documentation et messages d'erreur en français |
| Référence d'exigence | Le commit et la story citent leur `FR-xxx` ou `NFR-xxx` |

## Tests

| Critère | Vérification |
| --- | --- |
| TDD | Le test a été écrit avant le code (règle 07) |
| Règles de calcul | Les tests précèdent le code et se comparent à `data/resultats_attendus.json` |
| Couverture de branches | ≥ 90 % sur le code de calcul, **collectée hors de FrankenPHP, par le SAPI CLI** |
| Couverture de lignes | ≥ 90 % ailleurs |
| Cas limites | Les cas de `data/cas-limites/` passent, y compris les « non calculable » |
| Droits | Chaque opération testée pour les deux rôles, projet possédé ou non, et non authentifié |
| Parcours principaux | Test de navigateur sur le parcours touché, quand la story en modifie un |
| Aucun test instable | Le temps est injecté ; aucun `sleep` |

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Mise en forme conforme à sa maquette, **en thème clair et en thème sombre**, utilisable au clavier |
| Interface | Cas vides, en erreur et données manquantes traités (NFR-018) |
| Interface | Contraste d'au moins 4,5:1 pour le texte, 3:1 pour les graphiques (NFR-016) |
| API | L'action est disponible par l'API, documentée dans OpenAPI avec ses erreurs (FR-027, FR-029) |
| API | Erreurs au format RFC 9457 |
| Parité | Les droits se vérifient à l'identique pour l'écran, l'API et les exports (règle 5 du projet) |
| Persistance | Migration écrite et réversible ; clés d'unicité posées en base, pas seulement dans le code |

La maquette décrit l'écran cible, pas l'incrément d'un lot. Le critère porte
donc sur la **mise en forme** — mise en page, jetons, échelle typographique, les
deux thèmes — et non sur la liste des éléments affichés, que la story fixe. Quand
les deux divergent, la spécification l'emporte et l'écart est signalé.

## Documentation

| Critère | Vérification |
| --- | --- |
| Documentation à jour dans la même PR | Règle 10 |
| Spécification d'abord | Une évolution modifie `docs/` avant le code (règle 3 du projet) |
| ADR | Toute décision d'architecture notable a son ADR dans `docs/adr/` |
| Changelog | Format Keep a Changelog |

## Sécurité

| Critère | Vérification |
| --- | --- |
| Entrées validées côté serveur | Aucune confiance accordée au client (règle 11) |
| Aucune concaténation SQL | Requêtes paramétrées uniquement |
| Aucun secret dans le dépôt | Vérifié avant chaque commit |
| Aucune donnée personnelle complète journalisée | Ni mot de passe, ni jeton |
| Avis de sécurité | `composer audit` au vert à chaque livraison (NFR-009) |
| Données fictives uniquement | Règle non négociable 1 du projet |

## Ce que cette DoD ne reprend pas du gabarit

Deux critères du gabarit `bear-workflow` sont écartés, faute de source dans la
spécification :

| Critère du gabarit | Pourquoi il est écarté |
| --- | --- |
| « Couverture 80 % » | `docs/05-architecture.md` fixe 90 %, de branches sur le calcul |
| « API sous 200 ms » | La spécification fixe 2 secondes pour un écran, et ne dit rien de l'API prise isolément. Inventer un seuil contredirait la règle 6 du projet |
| « Validation PO en staging » | Le projet n'a ni PO distinct ni environnement de staging : il a une démonstration (NFR-025) |
