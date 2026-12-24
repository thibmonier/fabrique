# C4 niveau 2 — Conteneurs

```mermaid
graph TB
    subgraph users[" "]
        CP["Chef de projet"]
        DIR["Directeur"]
    end

    subgraph deploy["Image Docker unique"]
        WEB["<b>FrankenPHP + Caddy</b><br/>Serveur applicatif<br/>Mode worker"]
        APP["<b>Application Symfony 8.2</b><br/>PHP 8.6<br/>Twig, Stimulus, Live Components<br/>API Platform 5"]
        WORKER["<b>Messenger + Scheduler</b><br/>Imports, recalculs,<br/>appels au modèle"]
    end

    DB[("<b>PostgreSQL</b><br/>Données, files Messenger,<br/>cache")]
    IA["Fournisseur d'IA"]

    CP --> WEB
    DIR --> WEB
    WEB --> APP
    APP -->|"SQL"| DB
    APP -->|"dispatch"| WORKER
    WORKER -->|"transport en base"| DB
    WORKER -->|"texte anonymisé"| IA

    CI["<b>Intégration continue</b><br/>PHPUnit hors FrankenPHP,<br/>SAPI CLI, PHPStan, PER-CS"]
    CI -.->|"vérifie, ne s'exécute pas en production"| APP

    classDef c fill:#1f6feb,stroke:#0b4fb8,color:#fff
    classDef d fill:#8957e5,stroke:#6639ba,color:#fff
    classDef ext fill:#6e7681,stroke:#484f58,color:#fff
    class WEB,APP,WORKER c
    class DB d
    class IA,CI ext
```

## Conteneurs

| Conteneur | Technologie | Responsabilité |
| --- | --- | --- |
| Serveur applicatif | FrankenPHP avec Caddy | Sert l'application. Extensions à vérifier pour PHP 8.6 (CT-02). |
| Application | Symfony 8.2, PHP 8.6, API Platform 5 | Écrans, API, règles de calcul, droits. Un seul déploiement (ADR-01). |
| Traitements asynchrones | Messenger et Scheduler | Imports, recalculs de statut, appels au modèle. Transport en base au départ. |
| Base de données | PostgreSQL | Données, files Messenger, cache. |

## Point de vigilance : la couverture de tests

PHPUnit **ne s'exécute pas dans FrankenPHP**. La documentation officielle range
pcov parmi les extensions non supportées, non thread-safe. La couverture se
collecte par le SAPI CLI, hors du serveur (CT-15). Les tests des règles de
calcul n'en souffrent pas : ils sont du PHP pur, sans serveur ni base (CT-03).

L'existence d'un Xdebug stable pour PHP 8.6, nécessaire à la couverture de
branches, reste à vérifier (CT-16, R-16).
