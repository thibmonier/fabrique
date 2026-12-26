# Dépendances — Sprint 4

## Entre stories du sprint

```mermaid
graph LR
    US035["US-035 Grille et cartes<br/>5 pts"] --> US036["US-036 Graphiques de la fiche<br/>8 pts"]
    US035 --> US023["US-023 Accueil du chef de projet<br/>8 pts"]
    US035 --> US037["US-037 Quatre cartes de la fiche<br/>3 pts"]
    US036 --> US037
```

L'arête `US-036 → US-037` n'est pas une dépendance fonctionnelle : les deux stories écrivent dans
`templates/acces/projet.html.twig`. Elles sont séquencées pour éviter le conflit de fusion que le
sprint 3 a connu.

## Vers l'extérieur du sprint

| Story | Dépend de | État |
| --- | --- | --- |
| US-023 | US-007 — statut sur six critères | Livrée au sprint 2 |
| US-036 | US-013 — staffing à huit semaines | Livrée au sprint 3 |
| US-037 | US-012 — échéancier, pour le facturé | Livrée au sprint 3 |

Aucune dépendance bloquante n'est ouverte.

## Fichiers partagés, à séquencer

| Fichier | Stories | Ordre imposé |
| --- | --- | --- |
| `assets/styles/app.css` | US-035, US-036, US-023, US-037 | US-035 pose la grille ; les suivantes n'y ajoutent que leurs propres règles |
| `templates/acces/projet.html.twig` | US-036, US-037 | US-036 puis US-037 |
| `templates/_shell.html.twig` | US-035 | US-035 seule |
| `templates/acces/accueil_chef.html.twig` | US-023 | US-023 seule |
