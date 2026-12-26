# Sprint 2 — Revue

| Attribut | Valeur |
| --- | --- |
| Sprint | `sprint-2-statuts_et_explication` |
| Période | 25/12/2026 → 26/12/2026 (fin nominale 08/01/2027) |
| Objectif | « Un chef de projet voit le statut de chacun de ses projets, comprend d'où vient chaque chiffre, et obtient la même réponse à l'écran et par l'API. » |
| Engagé | 24 points, 5 stories, 34 tâches |
| Livré | 24 points, 5 stories, 34 tâches |
| Branche | `feature/sprint-2-statuts_et_explication`, 8 commits, non fusionnée |

## L'objectif est atteint

Les quatre volets de l'objectif sont démontrables sur l'application qui tourne.

**Le statut vient des six critères**, plus de la seule dérive. `docs/02` les énonce :
dérive de charge, écart de marge, échéance non facturée, reste à faire, consommé
supérieur au vendu, point hebdomadaire manquant. Les seuils sont devenus des
paramètres, et l'historique des changements est conservé dans `historique_statuts`.

**Les marges s'ouvrent sur leur calcul.** Chaque terme est affiché avec sa valeur,
et le détail indique d'où il vient. Un coût journalier reste masqué pour qui n'a pas
le droit de le voir — avec la réserve ci-dessous.

**Les anomalies d'import se nomment.** Un identifiant de projet inconnu est rapproché
avec prudence : l'exact l'emporte, sinon le retaillé en majuscules, et rien n'est
deviné au-delà. Chaque rapprochement produit une anomalie tolérée, donc visible.

**La parité écran / API est un contrat vérifié.** `ChannelParityTest` l'éprouve, et
depuis `TASK-071` la CI échoue si le contrat OpenAPI commité diverge du code, avec le
diff et la commande de réparation dans la sortie.

## Stories

| ID | Titre | Points | Tâches | Commit |
| --- | --- | --- | --- | --- |
| US-007 | Statut d'un projet sur les six critères | 8 | 10/10 | `c9e8a5b` |
| US-004 | Correspondance d'identifiants et anomalies | 5 | 6/6 | `8b5dd56` |
| US-034 | Parité des canaux et contrat OpenAPI | 5 | 7/7 | `743bb73` |
| US-002 | Veille des versions | 3 | 5/5 | `6e389dd` |
| US-006 | Marges et détail du calcul | 3 | 5/5 | `e1ff8b7` |
| TASK-071 | Garde-fou du contrat OpenAPI (transverse) | — | 1/1 | `33c6544` |

## Mesures

```
OK, but some tests were skipped!  (811 tests, 4771 assertions, 1 ignoré)
Couverture des lignes            : 98.33 %   (seuil 90 %)
Couverture branches src/Pilotage : 96.18 %   (seuil 90 %)
Couverture branches src/Acces    : 89.96 %   (seuil 85 %)
PER-CS 3.0 : 0 fichier sur 246
PHPStan niveau maximal, sans liste tolérée : aucune erreur
Deptrac : 0 violation, 0 dépendance non couverte
composer audit : aucune vulnérabilité
```

Face au sprint 1 : 436 → 811 tests, 2083 → 4771 assertions, 165 → 246 fichiers sous
contrôle de style. 143 fichiers modifiés, 8728 lignes ajoutées.

L'audit de fin de sprint (`audit.md`) note l'ensemble **95/100** : architecture 25/25,
sécurité 25/25, qualité du code 23/25, tests 22/25.

## Décisions prises pendant le sprint

- **Les seuils de statut deviennent de la configuration.** `DriftThreshold` portait un
  commentaire `shortcut:` l'annonçant ; `US-007` l'a tenu plutôt que d'ajouter les cinq
  autres critères à côté.
- **Le point hebdomadaire manquant ne change pas la santé du projet**, conformément à
  `docs/02` ligne 72 — contre ce qu'annonçait ma fiche `TASK-043`, corrigée.
- **Le rapprochement d'identifiants reste prudent** : `P 003` et `P03` restent inconnus.
  Deviner plus large produirait des chiffres faux sans le dire.
- **Pas de nouvel outil pour la veille des versions**, selon ADR-08 : `composer audit`,
  `npm audit`, `docker`, et une analyse de compatibilité maison.
- **Le contrat OpenAPI est commité** dans `docs/openapi.yaml` et comparé en CI.
  L'artefact de CI qui publiait `var/openapi.yaml` a été retiré en conséquence.

## Ce qui n'est pas livré, et pourquoi

- **La table de correspondance tenue à la main** de `US-004` — `P099 → P009`, le conflit
  non écrasé en silence, la cible refusée, et `GET /api/correspondances`. Trois de ses
  cinq scénarios Gherkin la décrivent ; **mes six fiches de tâches ne la couvraient
  pas**. La story est terminée au regard de mes tâches, pas de ses critères.
- **Le détail de calcul par l'API** pour `US-006` : la route
  `/api/projets/{id}/calculs/{indicateur}` n'existe pas. Un test reste ignoré, et il
  marque cet écart au lieu de le taire.

## Écarts à la définition de terminé, déclarés

- `US-006` ne satisfait pas « fonction disponible par l'API » (ci-dessus).
- `US-004` ne satisfait pas ses propres critères d'acceptation (ci-dessus).
- `project-management/architecture/api.md` est périmé sur quatre points : il cite la
  RFC 7807 quand le code implémente la 9457, annonce cinq filtres qui n'existent pas,
  omet `?q=` et le statut de la liste, et décrit `/api/anomalies` sans le paramètre
  `?import=` que la route exige.

## Questions ouvertes pour le Product Owner

1. **La fuite du coût journalier.** NFR-006 demande de le masquer, mais le droit
   `ProjectMarginView` le laisse déduire : sur P004, projet à un seul profil,
   `72 000 € × (1 − 32,2 %) / 119 j = 410,00 €`, soit le coût réel au centime.
   `ProjectView` expose `montant_contrat` et `IndicatorsPayload` `marge_terminaison`
   **depuis `US-005`** : l'API fuyait déjà, `US-006` n'a fait que le montrer à l'écran.
   La contradiction est entre l'exigence et le droit, pas dans le code.
2. **La mutation M6b survit.** Dans `PortfolioService::costTotal`, dégrader
   `authorize(Action::ProjectMarginView)` en `authorizeAuthenticated()` ne faisait
   échouer **aucun test** : `AccessPolicy` accorde ce droit aux deux profils, donc rien
   d'observable ne distingue la porte de « simplement connecté ». Mutation éprouvée
   quand la suite comptait 738 tests, non rejouée à 811 : aucun des tests ajoutés depuis
   ne vise ce point, mais la mesure date. Ce n'est pas un trou aujourd'hui ; c'en est un
   dès qu'un troisième profil existe.
3. **L'artefact de CI retiré** pour `var/openapi.yaml` : à remettre, ou à laisser ?
