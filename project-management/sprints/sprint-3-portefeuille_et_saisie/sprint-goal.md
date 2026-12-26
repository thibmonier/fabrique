# Sprint 3 : le portefeuille, et les chiffres qu'on y saisit

## Informations

| Attribut | Valeur |
| --- | --- |
| Numéro | 3 |
| Début | 2026-12-26 |
| Fin | 2027-01-09 |
| Durée | 14 jours calendaires |
| Capacité | 24 points |

Les sprints 1 et 2 ont livré 55 points en deux jours calendaires chacun, par des workers
parallèles. Le calendrier ci-dessus reste une tenue de registre : la vélocité en points
par jour n'a aucun sens ici, et les deux rétrospectives le disent.

## Sprint Goal

> « Un chef de projet lit tout son portefeuille d'un écran, et saisit dans
> l'application les chiffres dont le statut dépend. »

Le sprint 2 a rendu le statut explicable à partir des six critères de `docs/02`. Mais
deux de ces critères — l'échéance non facturée et le reste à faire — se nourrissent de
données qu'**aucun écran ne permet encore de saisir** : elles n'existent que par les
fixtures. Ce sprint ferme cet écart et sort de la fiche projet : la liste montre tous
les projets triés par dérive, l'échéancier suit ce qui est à facturer, le reste à faire
se saisit lot par lot, et le staffing prévu se lit sur huit semaines.

## Definition of Done

Celle du projet (`project-management/definition-of-done.md`), rappelée ici :

- [ ] Tests verts, y compris ceux des droits, prouvés par mutation
- [ ] Fonction disponible par l'API et décrite dans `docs/openapi.yaml`, que la CI vérifie
- [ ] Écran conforme à la maquette — les deux thèmes — et utilisable au clavier
- [ ] Cas vides, en erreur et données manquantes traités
- [ ] **Chaque critère d'acceptation couvert par au moins une tâche** (action de la rétrospective 2)
- [ ] Revue humaine avant la fusion

## Sprint Backlog

| ID | Titre | Points | Epic | Persona |
| --- | --- | --- | --- | --- |
| US-009 | Liste des projets triée par dérive | 5 | EPIC-002 | P-001 chef de projet |
| US-011 | Saisie du reste à faire par lot, historisée | 5 | EPIC-002 | P-001 chef de projet |
| US-012 | Échéancier de facturation et alerte de retard | 5 | EPIC-002 | P-002 directeur |
| US-013 | Staffing prévu à 8 semaines, ferme et provisoire | 5 | EPIC-002 | P-001 chef de projet |
| US-016 | Thème clair par défaut et choix conservé | 3 | EPIC-002 | tout utilisateur |

**Total engagé : 23 points sur 24.**

Les cinq stories appartiennent au lot 2 (EPIC-002 « Projets »), que le `README.md` du
projet place sur les sprints 3 à 5.

## Dépendances

| US | Bloquée par | État |
| --- | --- | --- |
| US-009 | US-007, US-008 | ✅ livrées au sprint 2 et au sprint 1 |
| US-011 | US-010 | ✅ livrée au sprint 1 |
| US-012 | US-007 | ✅ livrée au sprint 2 |
| US-013 | US-003 | ✅ livrée au sprint 1 |
| US-016 | US-008 | ✅ livrée au sprint 1 |

Aucune des cinq n'est bloquée. `US-014` (dashboard Projets, 8 points) attend `US-009` :
elle devient éligible au sprint 4, de même que `US-017` qui attend `US-016`.

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
| --- | --- | --- | --- |
| `US-016` contredit le comportement déjà livré | **Certaine** | Moyen | Voir la note ci-dessous : une décision produit est nécessaire avant de coder |
| Trois stories écrivent dans `templates/` et `assets/styles/app.css` | Forte | Moyen | Séquencer, comme `US-007` puis `US-006` au sprint 2 |
| Le volume des saisies de reste à faire fait grossir une lecture | Faible | Faible | La table existe déjà et sa clé primaire porte la date ; mesurer avant d'indexer, comme pour `temps` |
| Le reste à faire alimente un critère de statut déjà livré | Moyenne | Fort | Les tests de `US-011` doivent vérifier l'effet sur le statut, pas seulement la saisie |

## Notes

**`US-016` contredit ce qui tourne.** Son scénario nominal demande qu'un navigateur
réglé en sombre ouvre l'application **en clair**. Le contrôleur livré au sprint 2
(`assets/controllers/theme_controller.js`) fait l'inverse : sans préférence enregistrée,
il suit `prefers-color-scheme`. Deux de ses quatre scénarios sont en revanche déjà
satisfaits — le choix est conservé dans `localStorage`, et une préférence corrompue
retombe en clair, parce que `stored()` valide la valeur lue.

Son dernier scénario — « le graphique garde son fond clair » — ne peut pas être vérifié :
**aucun graphique n'existe**. Ils arrivent avec `US-014` et `US-017`.

`US-016` ne vaut donc pas 3 points en l'état : c'est une ligne à changer, deux scénarios
déjà verts, et un scénario invérifiable. La spécification l'emporte sur le code
(règle 03), mais c'est une décision produit, pas une correction de bug : suivre le
système est un choix défendable, et `docs/04` ne tranche pas.
