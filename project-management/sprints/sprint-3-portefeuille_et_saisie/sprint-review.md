# Revue du sprint 3 — portefeuille et saisie

| | |
| --- | --- |
| Sprint | `sprint-3-portefeuille_et_saisie` |
| Période | 26/12/2026 → 09/01/2027 |
| Revue | 26/12/2026 |
| Branche | `feature/sprint-3-portefeuille_et_saisie`, 11 commits |
| Base | `main` à `b09a5fd` |

## 1. L'objectif est-il atteint ?

> « Un chef de projet lit tout son portefeuille d'un écran, et saisit dans l'application les
> chiffres dont le statut dépend. »

**Oui pour la lecture, oui pour la saisie, avec deux réserves sur la saisie** que l'audit
UX a mises au jour après coup.

| Volet | État | Démonstrable |
| --- | --- | --- |
| Lire tout le portefeuille d'un écran | ✅ | `/projets`, trié par dérive décroissante |
| Les deux critères de statut qu'aucun écran ne nourrissait | ✅ | `/echeancier/{id}` et la saisie du reste à faire |
| Le staffing à huit semaines | ✅ | `/staffing/{id}`, ferme et prévisionnel séparés |
| Le thème clair par défaut | ✅ | Décision du 26/12, plus de repli sur le système |
| **Saisir sans créer de lot fantôme** | ❌ | Le champ « Lot » est un texte libre |
| **Un conflit qui ne s'écrase pas en revalidant** | ❌ | Revalider adopte la valeur de l'autre |

Le sprint 2 avait rendu le statut explicable à partir des six critères de `docs/02`. Deux de
ces critères se nourrissaient de données qu'aucun écran ne permettait de saisir. **C'est fait**
— mais l'unique écriture du prototype est aussi ce que les trois audits notent le plus bas.

## 2. Ce qui a été livré

| US | Titre | Pts | Tâches |
| --- | --- | --- | --- |
| US-009 | Liste des projets triée par dérive | 5 | 7/7 |
| US-011 | Saisie du reste à faire par lot | 5 | 8/8 |
| US-012 | Échéancier de facturation | 5 | 6/6 |
| US-013 | Staffing prévu à huit semaines | 5 | 6/6 |
| US-016 | Thème clair par défaut | 3 | 3/3 |

**23 points sur 23 engagés, 31 tâches sur 31**, plus `TASK-101` et `TASK-102` ajoutées en cours
de sprint. Aucune story reportée, aucune bloquée.

| Mesure | Sprint 2 | Sprint 3 |
| --- | --- | --- |
| Tests | 811 | **1001** |
| Assertions | 4 771 | **8 022** |
| Couverture de lignes | 98,33 % | 98,31 % |
| Branches `src/Pilotage` | 96,18 % | **96,54 %** |
| Branches `src/Acces` | 89,96 % | **90,12 %** |
| Audit technique | 95/100 | **92/100** |

Diff du sprint : **139 fichiers, 9 967 insertions, 159 suppressions**.

Les trois points perdus à l'audit technique ne viennent pas d'une régression : le barème
retire des points pour cinq méthodes longues et pour une pyramide de tests qui s'incline
davantage, sur une base de code qui a presque doublé.

## 3. Le changement de méthode, décidé en cours de sprint

Le Product Owner a inscrit une règle qui n'existait pas : **un écran se conçoit avant d'être
codé**, en cinq étapes — conception fonctionnelle, conception UX/UI, développement avec tests
visuels, audit UX/UI, audit technique et sécurité.

Ce sprint est le premier à la subir rétroactivement, et le dernier à pouvoir le faire :

| | |
| --- | --- |
| Quatre écrans codés sans maquette | Maquettés après coup, clair et sombre — 8 fichiers |
| Un cinquième codé contre la mauvaise maquette | `US-009` visait `dashboard-projets.html`, ma fiche pointait ailleurs |
| Écarts relevés | **49**, dont 8 bloquants, plus 12 contradictions de la spécification |
| Corrigés | **Aucun** : le Product Owner arbitre chaque ligne |
| Tableau écran ↔ maquette ↔ story | Créé dans `docs/04`, 16 lignes — il n'existait pas |
| Porte de Definition of Ready | `scripts/ci/check-mockup-coverage.php`, en CI |

Ce qui a permis la dérive est nommé : `docs/04` décrivait des composants, jamais des écrans.
Quatre écrans sont nés sans référence parce qu'aucune référence n'existait.

## 4. Deux décisions de périmètre, prises par le Product Owner

| Question | Décision du 26/12/2026 | Inscrite dans |
| --- | --- | --- |
| Niveau d'accessibilité visé | **AA** — ni marché public, ni public à accessibilité renforcée | `docs/04` |
| `scripts/` et `Tools/` | Style et normes oui ; architecture, couverture et tests non | `docs/05` |

Toutes deux ferment des constats d'audit sans écrire une ligne de code — et la seconde
**retire un point de l'audit technique du sprint 2**, où les 122 erreurs de PHPStan comptaient
comme un défaut.

## 5. Les audits

| Audit | Score |
| --- | --- |
| Accessibilité (AA) | **77/100**, aucun bloquant |
| UX / ergonomie | 58/100 |
| UI / design system | 62/100 |
| **Technique et sécurité** | **92/100** |
| dont **sécurité** | **25/25**, deuxième sprint au maximum |

Les trois bloquants sont tous côté UX, et deux appartiennent à `US-011` : le lot en texte
libre, et le conflit qui s'écrase. Le troisième, l'entrée « Imports » sans condition de
droits, est antérieur à ce sprint.

## 6. Les actions du sprint 2, honnêtement

| Action | État |
| --- | --- |
| La porte vérifie que chaque critère a une tâche | ✅ `scripts/ci/check-task-coverage.php`, en CI, mutation éprouvée |
| `Tools/` sous PHPStan | 🔁 **Close par décision**, pas par exécution : hors périmètre assumé |
| Exposer le détail de calcul par l'API | ❌ Non fait — le test reste ignoré |
| Créer `CHANGELOG.md` | ❌ Non fait, troisième sprint |
| Trancher la pyramide des tests | ❌ Non fait, et l'écart s'est creusé : 25 % → **18,7 %** d'unitaires |
| Mettre `api.md` à jour ou le supprimer | ❌ **Non touché** : 26 routes réelles, 28 citées |

**Deux sur six.** C'est le constat le plus sévère de cette revue, et il n'est pas nouveau :
trois de ces actions traînent depuis la rétrospective du sprint 2, et deux d'entre elles
reviennent dans le plan d'action de l'audit technique de ce sprint.

## 7. Ce qui n'est pas livré, et doit être dit

- **La table de correspondance d'`US-004`** (sprint 2) : toujours trois scénarios Gherkin et
  `GET /api/correspondances` sans implémentation.
- **Le détail de calcul par l'API** (`US-006`, sprint 2) : la définition de terminé n'est
  toujours pas satisfaite.
- **L'index `(projet_id, date_prevue)` d'`US-012`** : exigé par le critère de persistance,
  absent. Ma consigne « aucune migration nécessaire » était fausse sur ce point.
- **Les 49 écarts de maquette** : aucun corrigé, par consigne.
- **Le favicon** : absent de tous les écrans livrés.

## 8. Questions pour le Product Owner

1. **La fuite du coût journalier** reste ouverte depuis `US-005` : `410,00 €` reste dérivable
   sur P004 pour qui n'a pas le droit `cost.daily.view`. NFR-006 et le droit
   `ProjectMarginView` se contredisent.
2. **`U-02`, le conflit de saisie** : revalider écrase est un comportement assumé par le code.
   Soit le message l'annonce, soit revalider demande un geste explicite. Lequel ?
3. **`symfony/ux-live-component`** a été ajouté contre la règle 24, sur un brief erroné de ma
   part qui l'annonçait déjà installé. À garder ou à retirer ?
4. **Les 12 contradictions de la spécification**, dont une de confidentialité : le mot
   « congés » figure dans `docs/02`, dans `resultats_attendus.json` et dans une maquette,
   alors que NFR-007 interdit tout motif d'absence.

## 9. Fiabilité de cette revue

- **Aucune démonstration n'a été faite devant le Product Owner** : les écrans ont été ouverts
  par des agents, dans des piles jetables, en mode développement.
- **Aucun des trois audits UI/UX ne s'est connecté en chef de projet** — tous jugent depuis le
  compte du directeur, les cookies de `localhost` étant partagés entre les ports.
- Les chiffres de tests et de couverture viennent d'une **unique mesure en isolation**, faite
  après le dernier commit.
- Le test Panther instable signalé par un worker **n'a pas été reproduit**, trois exécutions
  durant. Sa cause reste inconnue.
