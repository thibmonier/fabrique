# Sprint 2 : les chiffres s'expliquent

## Informations

| Attribut | Valeur |
| --- | --- |
| Numéro | 2 |
| Début | 2026-12-25 |
| Fin | 2027-01-08 |
| Durée | 14 jours calendaires |
| Capacité | 24 points |

Le sprint 1 était nominalement prévu jusqu'au 07/01/2027 et s'est terminé le 25/12/2026,
toutes ses stories livrées. Le calendrier ci-dessus est donc une tenue de registre, pas
une prévision : la rétrospective du sprint 1 explique pourquoi la vélocité en points par
jour n'a aucun sens ici.

## Sprint Goal

> « Un chef de projet voit le statut de chacun de ses projets, comprend d'où vient
> chaque chiffre, et obtient la même réponse à l'écran et par l'API. »

Le sprint 1 a prouvé que la chaîne fonctionne de bout en bout. Celui-ci rend les
chiffres **explicables** : le statut cesse d'être une seule dérive pour devenir les six
critères de `docs/02`, les marges s'ouvrent sur leur calcul, les anomalies d'import se
nomment, et la parité écran / API devient un contrat vérifié plutôt qu'une intention.

## Definition of Done

Celle du projet (`project-management/definition-of-done.md`), rappelée ici :

- [ ] Tests verts, y compris ceux des droits
- [ ] Fonction disponible par l'API et décrite dans OpenAPI
- [ ] Écran conforme à la maquette — mise en forme, les deux thèmes — et utilisable au clavier
- [ ] Cas vides, en erreur et données manquantes traités
- [ ] Revue humaine avant la fusion (manquée sur la PR #1, tenue sur les PR #2 et #3)

## Sprint Backlog

| ID | Titre | Points | Epic | MoSCoW |
| --- | --- | --- | --- | --- |
| US-007 | Statut d'un projet : seuils paramétrables et historique | 8 | EPIC-001 | Must |
| US-004 | Correspondance d'identifiants et anomalies | 5 | EPIC-001 | Must |
| US-034 | Parité écran / API et contrat OpenAPI à jour | 5 | EPIC-001 | Must |
| US-002 | Veille des versions et des avis de sécurité | 3 | EPIC-001 | Must |
| US-006 | Marges vendue et à terminaison, avec détail du calcul | 3 | EPIC-001 | Must |

**Total engagé : 24 points**

`US-006` est passée de 5 à 3 points après le sprint 1 : `US-005` a livré le calcul des
deux marges et leur exposition par l'API, et `US-008` le masquage du coût journalier.
Il reste l'affichage et le détail du calcul.

## Dépendances

Toutes les stories bloquantes sont livrées.

| US | Bloquée par | État |
| --- | --- | --- |
| US-002 | US-001 | ✅ `done` |
| US-004 | US-003 | ✅ `done` |
| US-006 | US-005 | ✅ `done` |
| US-007 | US-005 | ✅ `done` |
| US-034 | US-001, US-008 | ✅ `done` |

Aucune dépendance entre les cinq stories de ce sprint : elles sont parallélisables, ce
qui n'était pas le cas au sprint 1 où quatre vagues se sont enchaînées.

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
| --- | --- | --- | --- |
| Les six critères de statut font exploser `src/Pilotage` | Moyenne | Moyen | Un critère = une classe, le statut est le plus grave ; le seuil de 90 % de branches mord déjà |
| Les seuils deviennent de la configuration non testée | Moyenne | Fort | `docs/02` dit « des paramètres, pas des constantes » : les valeurs par défaut restent testées contre `data/resultats_attendus.json` |
| L'historique de statut appelle une table de plus | Forte | Faible | Prévue par `docs/03` ; migration et index décidés avec la story |
| La parité écran / API se vérifie à la main | Moyenne | Fort | `ChannelParityTest` existe depuis `US-008` : l'étendre, pas en écrire un second |
| La veille des versions produit du bruit hebdomadaire | Moyenne | Moyen | ADR-08 : une seule issue, avec analyse de compatibilité et de criticité |

## Notes

Les quatre actions de la rétrospective du sprint 1 sont traitées avant ce sprint :
Panther installé et pilotant un vrai navigateur, relecture humaine tenue sur les PR #2
et #3, index de lecture sur `temps` mesuré au volume d'ADR-03, et le trou de données qui
alerte au lieu de répondre 500.
