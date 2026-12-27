# Dépendances — Sprint 5

## Entre stories du sprint

```mermaid
graph LR
    ACTIONS["Actions de la rétrospective<br/>TASK-130 à TASK-157<br/>39,5 h"] --> US038["US-038 Intégration continue proportionnée<br/>5 pts"]
    ACTIONS --> US024["US-024 Page utile sans alerte<br/>3 pts"]
```

Les deux stories ne se touchent pas : `US-038` ne modifie que `.github/workflows/ci.yml` et
`docs/05`, `US-024` ne modifie que l'accueil du chef de projet. Elles peuvent être menées en
parallèle **une fois le bloc d'actions engagé**, parce que la rétrospective du sprint 4 place les
actions 3, 4 et 5 avant toute nouvelle story.

La flèche n'est donc pas une dépendance technique : c'est l'ordre décidé par le Product Owner.

## À l'intérieur du bloc d'actions

```mermaid
graph TD
    T130["TASK-130 CHANGELOG"] --> T131["TASK-131 contrôle CI"]
    T132["TASK-132 index échéances"] --> T133["TASK-133 plan de requête"]
    T134["TASK-134 docs/05 image prod"] --> T135["TASK-135 liste blanche"] --> T136["TASK-136 preuve rouge 1"]
    T137["TASK-137 docs/05 décisions"] --> T138["TASK-138 paquets déclarés"] --> T139["TASK-139 champ des stories"] --> T140["TASK-140 preuve rouge 4"]
    T141["TASK-141 composition"] --> T142["TASK-142 mesure de fidélité"] --> T143["TASK-143 preuve rouge 2"]
    T146["TASK-146 docs/05 pyramide"] --> T147["TASK-147 seuil en CI"]
    T149["TASK-149 ADR-06 amendé"] --> T150["TASK-150 droits du graphique"]
    T151["TASK-151 docs/02 calculs"] --> T152["TASK-152 déplacement"] --> T153["TASK-153 oracle"]
    T152 --> T154["TASK-154 preuve rouge 3"]
    T155["TASK-155 docs/03 lots"] --> T156["TASK-156 validation serveur"] --> T157["TASK-157 preuve rouge 5"]
```

Quatre tâches n'ont aucune dépendance et peuvent démarrer le premier jour : `TASK-130`, `TASK-144`,
`TASK-145`, `TASK-148`. Elles pèsent 3,5 h à elles quatre et ferment trois actions.

**Chaque chaîne commence par un document.** C'est la règle 3 du projet, et c'est la seule forme qui
a tenu au sprint 4 : `2a7b3d8` a écrit `docs/05` avant de corriger l'image de production.

## Vers l'extérieur du sprint

| Élément | Dépend de | État |
| --- | --- | --- |
| `TASK-141` — composition des écrans | `TASK-108` du sprint 4, qui a posé les régions | Livrée |
| `TASK-142` — mesure de fidélité | `LayoutCompositionTest`, qu'elle généralise | Livrée au sprint 4 |
| `TASK-150` — droits du graphique | Arbitrage `ADR-06` du Product Owner | Rendu le 27/12/2026 |
| `TASK-155` à `TASK-157` — lot fermé | Arbitrage U-01 du Product Owner | Rendu le 27/12/2026 |
| `TASK-148` — `US-006` amendée | Arbitrage de l'action 8 | Rendu le 27/12/2026 |
| US-024 | US-023, accueil du chef de projet | Livrée au sprint 4 |
| US-038 | Scission de la CI du 27/12/2026 | Livrée, 4 min 06 s mesurées |

Aucune dépendance bloquante n'est ouverte.

## Fichiers partagés, à séquencer

| Fichier | Tâches | Ordre imposé |
| --- | --- | --- |
| `.github/workflows/ci.yml` | TASK-131, 135, 138, 139, 141, 147, 154, 159, 160 | **Le plus disputé du sprint.** Les contrôles s'ajoutent un par un ; la réorganisation de `US-038` (159, 160) passe en dernier, une fois tous les contrôles en place |
| `docs/05-architecture.md` | TASK-134, 137, 146, 149, 158 | Une section par tâche, jamais deux en même temps |
| `scripts/ci/check-decision-coherence.php` | TASK-138, 139 | 138 puis 139, même fichier |
| `src/Web/Portfolio/HomeFiguresService.php` | TASK-152, 163 | 152 d'abord : le calcul part avant que `US-024` n'ajoute du contenu |
| `docs/04-design-system.md` | TASK-141, 155 | 141 pose le tableau des régions, 155 clôt l'écart U-01 |

`.github/workflows/ci.yml` est le fichier à surveiller : neuf tâches y écrivent. Le sprint 3 a connu
un conflit de fusion sur un fichier partagé par trois stories ; ici le même fichier en compte neuf,
d'où l'ordre imposé plutôt qu'une exécution libre.
