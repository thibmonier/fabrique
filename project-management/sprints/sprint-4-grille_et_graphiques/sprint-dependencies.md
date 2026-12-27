# Dépendances — Sprint 4

## Entre stories du sprint

```mermaid
graph LR
    US035["US-035 Grille et cartes, et les quatre cartes de la fiche<br/>8 pts"] --> US036["US-036 Graphiques de la fiche<br/>8 pts"]
    US035 --> US023["US-023 Accueil du chef de projet<br/>8 pts"]
```

US-035 et US-036 écrivent toutes deux dans `templates/acces/projet.html.twig` : elles sont
séquencées pour éviter le conflit de fusion que le sprint 3 a connu.

US-037 n'existe pas : ses trois points et ses cinq scénarios ont été absorbés par US-035 le
26/12/2026, pour que la story soit vérifiable seule. Ce document la nommait encore jusqu'à la
clôture du sprint, le 27/12/2026.

## Vers l'extérieur du sprint

| Story | Dépend de | État |
| --- | --- | --- |
| US-023 | US-007 — statut sur six critères | Livrée au sprint 2 |
| US-036 | US-013 — staffing à huit semaines | Livrée au sprint 3 |
| US-035 | US-012 — échéancier, pour le facturé des quatre cartes | Livrée au sprint 3 |

Aucune dépendance bloquante n'est ouverte.

## Fichiers partagés, à séquencer

| Fichier | Stories | Ordre imposé |
| --- | --- | --- |
| `assets/styles/app.css` | US-035, US-036, US-023 | US-035 pose la grille ; les suivantes n'y ajoutent que leurs propres règles |
| `templates/acces/projet.html.twig` | US-035, US-036 | US-035 puis US-036 |
| `templates/_shell.html.twig` | US-035 | US-035 seule |
| `templates/acces/accueil_chef.html.twig` | US-023 | US-023 seule |
