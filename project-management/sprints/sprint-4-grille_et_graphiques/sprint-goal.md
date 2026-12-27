# Sprint 4 : l'application ressemble à ses maquettes

## Informations

| Attribut | Valeur |
| --- | --- |
| Numéro | 4 |
| Identifiant | `sprint-4-grille_et_graphiques` |
| Début | 2026-12-26 |
| Fin | 2027-01-09 |
| Durée | 10 jours ouvrés |
| Capacité | 24 points |

## Sprint Goal

> « Un chef de projet ouvre un écran et le lit d'un coup d'œil : une composition, quatre chiffres
> qui répondent à une question, et des graphiques qui montrent la dérive au lieu de la laisser
> déduire. »

## Pourquoi ce sprint existe

Le Product Owner a constaté le 26/12/2026 que les écrans devenaient illisibles, et a posé
l'alternative : redresser le visuel, ou repartir de zéro. Les captures des douze écrans, comparées
aux maquettes validées le 24/12/2026, donnent trois causes mesurées :

1. **Aucune composition.** Chaque écran empile des cartes pleine largeur. `app.css` ne connaît que
   `repeat(auto-fit, minmax(220px, 1fr))`, qui fabrique mécaniquement une rangée de quatre puis une
   rangée de deux dès qu'un écran porte six cartes — d'où le trou de la fiche projet.
2. **Des ingrédients au lieu d'un plat.** La fiche porte six cartes de chiffres bruts là où la
   maquette validée en porte quatre qui répondent chacune à une question.
3. **Aucun graphique, nulle part.** Un outil de pilotage sans une seule courbe se lit comme un
   navigateur de base de données.

**La faisabilité des maquettes est établie, non supposée** : leurs graphiques comptent 13 `<svg>`
sur la fiche, 23 sur l'accueil et 47 sur le tableau de bord, pour **zéro `<canvas>` et zéro
`<script>`**. Ils sont reproductibles en Twig, sans Node ni bibliothèque.

## Sprint Backlog

| Ordre | ID | Titre | Points | Pourquoi à cette place |
| --- | --- | --- | --- | --- |
| 1 | US-035 | Une grille unique, et la fiche qui l'habite : quatre cartes décidées | 8 | **En premier, sur demande du Product Owner.** Sans elle, chaque story refabrique sa mise en page et la dérive rouvre. Absorbe US-037 le 26/12/2026 : 5 + 3 points |
| 2 | US-036 | Les deux graphiques de la fiche, en SVG servi par le serveur | 8 | Le plus gros levier visuel ; hérite de la grille |
| 3 | US-023 | Accueil du chef de projet : alertes classées et à faire | 8 | La raison d'être du produit, absente de sa page d'accueil |

**Total engagé : 24 points, pour une capacité de 24.**

## Definition of Done

Celle du projet, plus deux exigences propres à ce sprint :

- [ ] Tests verts, y compris ceux des droits
- [ ] Fonction disponible par l'API et décrite dans OpenAPI
- [ ] Écran conforme à sa maquette, en thème clair **et sombre**
- [ ] Cas vides, en erreur et données manquantes traités
- [ ] **Chaque scénario d'acceptation est couvert par au moins une tâche nommée** (action de la rétrospective du sprint 3)
- [ ] **Chaque écran touché est comparé à sa maquette validée par une capture, pas par lecture de code**

## Dépendances

| Story | Dépend de | État |
| --- | --- | --- |
| US-035 | *aucune* | — |
| US-036 | US-035 | Dans le sprint, ordre 1 |
| US-023 | US-007 (fait), US-035 | US-007 livrée au sprint 2 |

Aucune dépendance sortante du sprint n'est non résolue.

## Risques identifiés

| Risque | Probabilité | Impact | Mitigation |
| --- | --- | --- | --- |
| Les courbes des indicateurs de l'accueil demandent un historique qui n'existe pas | Élevée | Moyen | **Déjà tranché** : US-023 livre les quatre indicateurs sans leur courbe, pour la même raison que la mini-courbe « 8 semaines » de la liste (écart L5). L'historique hebdomadaire de l'atterrissage n'est ni dans `docs/03` ni dans US-007 |
| Les jetons `--chart-*` ne suivent pas le thème sombre | Élevée | Moyen | Mesuré par l'audit UI du 26/12/2026. US-036 exige 3:1 par série ; le sujet de fond reste US-017 |
| Trois stories touchent `templates/acces/projet.html.twig` et `app.css` | Élevée | Élevé | Séquencement strict : la grille d'abord, puis US-036, puis US-023. Pas de parallélisation sur ces deux fichiers |
| La composition redérive au sprint suivant | Moyenne | Élevé | Une tâche transverse ajoute un contrôle de composition en intégration continue |

## Notes

- US-009 (onze colonnes de la liste) **n'est pas dans ce sprint** : 27 points dépassaient la
  capacité. La liste reste lisible aujourd'hui ; sa mini-courbe dépend du même historique manquant.
- US-009, US-010, US-011, US-012 et US-013 sont `done` avec des critères d'interface désormais plus
  larges que ce qui a été livré, conséquence voulue de la reconvergence du 26/12/2026. Les quatre
  cartes de la fiche, reprises dans US-035, ferment la part la plus visible de cette dette ; le
  reste est du travail de sprint 5.
- US-037 n'a jamais existé comme story : ses trois points et ses cinq scénarios sont passés dans
  US-035 le 26/12/2026. Ce document la portait encore comme quatrième story jusqu'à la clôture du
  sprint, le 27/12/2026.
