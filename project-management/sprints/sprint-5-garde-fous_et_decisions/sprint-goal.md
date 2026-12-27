# Sprint 5 : la CI arrête ce que les audits trouvaient

## Informations

| Attribut | Valeur |
| --- | --- |
| Numéro | 5 |
| Identifiant | `sprint-5-garde-fous_et_decisions` |
| Début | 2026-12-27 |
| Fin | 2027-01-10 |
| Durée | 10 jours ouvrés |
| Capacité | 24 points |
| Engagé en stories | 8 points |

## Sprint Goal

> « Un défaut visuel, une image de production cassée, un calcul écrit au mauvais endroit ou une
> décision contournée sont arrêtés par l'intégration continue avant la fusion, au lieu d'être
> découverts par un audit une fois le code sur `main`. »

## Pourquoi ce sprint existe

La rétrospective du sprint 4 a posé une question chiffrée et y a répondu : **les cinq bloquants du
sprint ont tous été trouvés par des audits, et aucun par la CI — zéro sur cinq.** Elle a fixé la
cible du sprint 5 à **au moins trois sur cinq**, vérifiée en réintroduisant chaque défaut.

Deux faits rendent ce sprint nécessaire plutôt que confortable :

1. **Les actions ne se font pas si elles n'ont pas d'identifiant.** Six actions ont été écrites à la
   rétrospective du sprint 3 ; **zéro** a été faite. La cause n'est pas la charge, c'est la forme :
   elles vivaient dans un document que personne ne relit. Chaque action de ce sprint est une tâche
   `TASK-xxx` dans `.bmad/sprint-status.yaml`, donc visible au tableau et comptée au burndown.
2. **La règle « maquette avant code » a déplacé l'erreur, elle ne l'a pas supprimée.** Avant : des
   écrans sans référence. Après : des écrans avec une référence que personne ne compare. La porte
   vérifie qu'un fichier existe ; elle ne mesure rien. Le sprint la transforme en mesure.

Le Product Owner a tranché le 27/12/2026 sur les quatre arbitrages que la rétrospective lui
soumettait : `ADR-06` est amendé vers le SVG serveur, le lot devient une liste fermée, `US-006` est
amendée plutôt que complétée, et le sprint prend **peu de stories** pour que les actions tiennent.

## Les cinq bloquants et le garde-fou qui les arrêtera

| # | Bloquant du sprint 4 | Garde-fou | Preuve rouge |
| --- | --- | --- | --- |
| 1 | L'image `prod` ne démarre pas depuis un dépôt propre | Emploi « image de production » durci, `.dockerignore` en liste blanche | `TASK-136` |
| 2 | Fiche projet : 0 px entre les sections | Mesure Panther des hauteurs et espacements contre la maquette | `TASK-143` |
| 3 | Deux règles de calcul écrites hors de `src/Pilotage` | `check-calculation-location.php` | `TASK-154` |
| 4 | `US-036` livre ce que `ADR-06` écarte | `check-decision-coherence.php` et le champ « Décisions applicables » | `TASK-140` |
| 5 | Lot de saisie en texte libre, marge qui dérive | Liste fermée validée côté serveur | `TASK-157` |

**Cible : cinq sur cinq.** La rétrospective en demandait trois ; les cinq sont à portée parce que
chacun tient en un contrôle et une preuve, non en une refonte.

## Sprint Backlog

| Ordre | ID | Titre | Points | Pourquoi à cette place |
| --- | --- | --- | --- | --- |
| 1 | — | Les dix actions de la rétrospective et les trois bloquants ouverts | — | La rétrospective l'exige : les actions 3, 4 et 5 passent **avant toute nouvelle story** |
| 2 | US-038 | Une intégration continue proportionnée au changement | 5 | Elle répond à la question 3 du Product Owner : des audits avant la fusion supposent une CI courte |
| 3 | US-024 | Page utile sans alerte | 3 | Petite, sa maquette existe dans les deux thèmes, et elle éprouve la nouvelle mesure de fidélité |

**Total engagé : 8 points de stories, plus 39,5 h d'actions et de bloquants.**

Le reste de la capacité ne part pas en stories volontairement. Les 30 tâches transverses pèsent
39,5 h estimées, soit l'équivalent de six à sept points au rythme du sprint 4 (92 h pour 24 points) ;
le total du sprint est de 56,5 h estimées contre 92 h au sprint précédent. Cet écart est le prix
annoncé d'un sprint de garde-fous, et il laisse de la marge pour les preuves rouges, qui sont la
partie du travail dont la durée se connaît le moins bien.

## Definition of Done (rappel)

- [ ] Tests verts, y compris ceux des droits
- [ ] Fonction disponible par l'API et décrite dans OpenAPI
- [ ] Écran conforme à la maquette, utilisable au clavier, clair et sombre
- [ ] Cas vides, en erreur et données manquantes traités
- [ ] La référence de l'exigence citée dans la story, le test et le commit
- [ ] Une évolution modifie d'abord la spécification, puis le code

## Dépendances

| Élément | Dépend de | État |
| --- | --- | --- |
| `TASK-141` (composition) | `TASK-108` du sprint 4 | Livrée |
| `TASK-150` (droits du graphique) | `ADR-06` amendé (`TASK-149`) | Arbitré le 27/12/2026 |
| `TASK-152` (déplacement des calculs) | `docs/02` amendé (`TASK-151`) | À faire, règle 3 |
| `TASK-156` (lot fermé) | `docs/03` amendé (`TASK-155`) | À faire, règle 3 |
| US-024 | US-023 — accueil du chef de projet | Livrée au sprint 4 |
| US-038 | La scission de la CI du 27/12/2026 | Livrée, mesurée à 4 min 06 s |

Aucune dépendance bloquante n'est ouverte.

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
| --- | --- | --- | --- |
| La mesure de fidélité (`TASK-142`) produit du bruit : tolérance trop serrée, tests instables | Forte | Fort — un test instable est pire qu'aucun test | La tolérance est explicite et justifiée dans le test ; les valeurs sont lues dans la maquette, jamais codées en dur |
| La détection de périmètre (`TASK-159`) classe mal un changement et laisse passer du code non testé | Moyenne | Fort | Au moindre doute, la suite tourne : un faux positif coûte 4 minutes, un faux négatif laisse passer du code |
| Le déplacement des calculs (`TASK-152`) change un chiffre affiché | Moyenne | Moyen | Les deux règles reçoivent leur oracle avant le déplacement ; tout écart révèle une divergence préexistante |
| Dix actions dans un sprint qui en a vu zéro aboutir en trois sprints | Moyenne | Fort | Chaque action est une tâche comptée au burndown ; la rétrospective du sprint 5 devra dire « faite » ou « supprimée avec sa raison », jamais « reportée » |
| L'emploi `coverage` n'a jamais tourné sur un exécuteur avant la fusion de la PR #9 | Faible | Moyen | Sa première exécution réelle est en cours ; son verdict est attendu avant toute autre modification de la CI |

## Notes de planification

- Les quatre arbitrages du Product Owner, pris le 27/12/2026 : `ADR-06` amendé vers le SVG serveur ;
  lot en liste fermée ; `US-006` amendée et son test ignoré supprimé ; peu de stories.
- `TASK-129` du sprint 4 n'est pas reportée telle quelle : elle devient `TASK-141`, avec la mesure
  de `TASK-142` qui lui manquait pour avoir un sens.
- Les trois actions que le Product Owner n'a pas eu à trancher — supprimer `api.md`, amender la
  pyramide des tests, inscrire la règle de méthode dans `CLAUDE.md` — sont planifiées selon la
  recommandation de la rétrospective. Il peut les retirer.
- Aucune maquette nouvelle n'est à créer : `US-038` ne porte aucun écran, et `US-024` s'appuie sur
  `accueil-chef-de-projet.html`, qui existe en clair et en sombre.
