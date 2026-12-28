# ADR-06 — Bibliothèque de graphiques

- **Statut** : remplacé par la décision du 27/12/2026 ci-dessous (SVG écrit par le serveur)
- **Date** : 2026-12-24, amendé le 2026-12-27
- **Référence** : `docs/05-architecture.md`, DES-03, DES-04, DES-05, `docs/04-design-system.md`, ADR-02, US-036

## Décision en vigueur (Product Owner, 27/12/2026)

Les graphiques sont **écrits par le serveur en SVG inline, avec Twig**, sans bibliothèque
ni script. C'est ce que `US-036` a livré, et l'option la moins chère.

| Exigence | Comment elle est tenue |
| --- | --- |
| Lecteur d'écran | `role="img"` et un `aria-label` qui énonce le constat avec les chiffres |
| Valeur exacte au clavier | Tableau « Voir les données du graphique », à partir des mêmes données |
| Aucun second calcul (NFR-010) | Le tracé reçoit les chiffres que l'application calcule déjà |

**Ce que la décision coûte.** Pas d'infobulle au survol sans JavaScript. La valeur exacte
se lit dans le tableau des données ; `docs/04-design-system.md` demande la « valeur exacte
au survol et au clavier », et le survol n'est pas tenu par une infobulle de l'application.
Les gabarits livrés posent des éléments `<title>` que le navigateur peut afficher au
survol : affichage natif, sans maîtrise du délai ni du style, qui ne sert pas le clavier.

---

## Décision initiale du 24/12/2026 (historique, remplacée)

Ce qui suit est conservé pour mémoire et ne s'applique plus. Elle retenait Symfony UX
Chart.js, qui n'a pas été installé, et écartait le SVG servi par le serveur.

### Contexte

C'était le seul ADR de `docs/05-architecture.md` sans position de départ. Le
projet étant un monolithe Symfony servi par Twig, Stimulus et Live Components
(ADR-02), l'orientation retenue est d'utiliser **au maximum les composants
Symfony** plutôt que d'ajouter un écosystème JavaScript parallèle.

### Décision

**Symfony UX Chart.js** (`symfony/ux-chartjs`), le pont Symfony officiel vers
Chart.js.

| Pourquoi | Détail |
| --- | --- |
| Cohérence avec ADR-02 | Le graphique se déclare en PHP, se rend en Twig, se pilote par un contrôleur Stimulus. Aucun point d'entrée JavaScript séparé |
| Pont officiel | `symfony/ux-chartjs` fait partie de la liste des paquets Symfony UX, au même titre que Turbo, Twig Components et Live Components |
| Compatibilité | Le paquet demande PHP ≥ 8.1 et `symfony/stimulus-bundle` ; `symfony/ux-turbo` demande PHP ≥ 8.4. Les deux sont compatibles avec PHP 8.6 |
| Licence | MIT, dépendance publique déclarée (règle 2 de `CLAUDE.md`) |

### Ce qui a emporté la décision : FR-032 et FR-034

Deux exigences ne sont pas des réglages courants — le **rendu clair forcé sous
thème sombre** (FR-032) et l'**export en clair** (FR-034). Beaucoup de
bibliothèques lient leur thème à celui de la page par la cascade CSS, et obtenir
l'inverse demande alors de réécrire leur thème.

Chart.js ne lit pas la cascade : **ses couleurs viennent de sa configuration
JavaScript**. Un graphique garde donc la palette qu'on lui donne, quel que soit
le thème de la page. Ce qui est une limite ailleurs — un graphique qui ignore le
CSS — est ici exactement ce que la spécification demande. La palette vient de
`design/theme.css` et est injectée dans la configuration, ce qui satisfait aussi
FR-033.

### La réserve : le canvas et l'accessibilité

Chart.js dessine dans un `<canvas>`. Un canvas n'a **aucun nœud du DOM par
point** : il est opaque au clavier et aux technologies d'assistance. Or
`docs/04-design-system.md` exige, pour chaque graphique :

- la valeur exacte **au survol et au clavier** ;
- un **tableau des données accessible depuis chaque graphique**.

Ce tableau n'est donc pas un supplément d'accessibilité : **c'est le chemin
clavier et lecteur d'écran**, et il est obligatoire. Il est rendu côté serveur
en Twig, à partir des mêmes données que le graphique — donc des mêmes règles de
calcul (NFR-010), sans recalcul.

| Exigence | Comment elle est tenue |
| --- | --- |
| Valeur exacte au survol | Infobulle Chart.js |
| Valeur exacte au clavier | Tableau de données rendu en Twig, atteignable au clavier |
| Tableau des données | Même source que le graphique, pas un second calcul |
| Contraste ≥ 3:1 | Palette du projet, mesurée (NFR-016) |

**À vérifier dans le lot 1, avant de construire les dashboards** : que le couple
canvas + tableau satisfait réellement NFR-015 et NFR-016 sur un écran réel, avec
un lecteur d'écran. Si cette vérification échoue, l'alternative est une
bibliothèque rendant du SVG, où chaque point est un nœud du DOM focalisable.
C'est la seule raison qui ferait rouvrir cet ADR.

### Alternatives écartées

| Alternative | Pourquoi écartée |
| --- | --- |
| Bibliothèque SVG en JavaScript direct (D3, ECharts) | Écosystème JavaScript parallèle, contraire à l'orientation « composants Symfony en priorité » et à ADR-02 |
| Graphiques rendus côté serveur en SVG | Pas d'infobulle au survol sans JavaScript ; DES-04 exige la valeur exacte au survol |
| Plusieurs bibliothèques selon le type de graphique | `docs/05-architecture.md` impose une seule bibliothèque |

### Conséquences

- Les six familles de graphiques de `docs/04` (mini-courbe, barres horizontales, barres empilées, courbe, nuage de points) se construisent toutes avec le même pont.
- Chaque graphique livré s'accompagne de son tableau de données : c'est une ligne de la Definition of Done, pas une option.
- La palette est définie une fois dans `design/theme.css` et injectée ; aucun graphique n'utilise la palette par défaut de la bibliothèque.
- US-017 porte la vérification de FR-032, FR-033 et FR-034 ; US-014 porte celle du tableau de données et du parcours clavier.
