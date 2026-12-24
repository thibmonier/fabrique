# Personas

> Généré par `/bear-workflow:plan --only=prd` le 2026-12-24.
>
> **Avertissement sur la valeur de ce document.** Ces personas sont *dérivés*
> du tableau des droits de `docs/01-specification-prototype.md` et des tests
> PT-04 à PT-08. Ils ne viennent d'aucun entretien : aucun utilisateur réel
> n'a encore été rencontré, et la spécification avertit elle-même qu'un essai
> mené par l'auteur seul ne suffit pas à conclure PT-04 et PT-05 (risque R-01).
> Les citations sont **illustratives et fictives**. À confronter à de vrais
> utilisateurs dès que possible, et à corriger alors.
>
> Toutes les personnes nommées sont fictives, conformément à la règle 1.

## P-001 — Chef de projet (principal)

**Identité.** Camille Roux, chef de projet sur le site A, quatre projets en
cours : un forfait au portail adhérents, une refonte d'intranet, une
application terrain en centre de services, une TMA de catalogue.

> « Je sais que deux de mes projets dérivent. Ce que je ne sais pas, c'est
> lequel coûte le plus cher à l'entité, ni ce que je dois demander. »

**Contexte.** Le point hebdomadaire est aujourd'hui une corvée : il faut
rouvrir plusieurs sources, recopier des chiffres et réécrire une analyse dont
personne ne confirme qu'elle est lue. Le reste à faire est estimé de tête.

**Objectifs**

1. Remplir le point hebdomadaire en moins de 10 minutes, une fois pris en main (PT-04).
2. Voir, sans calcul manuel, ce que sa dérive coûte en marge.
3. Obtenir une décision du directeur quand il est bloqué, sans relancer par e-mail.

**Frustrations**

1. Les chiffres ne concordent pas entre les sources, et personne ne sait lequel fait foi.
2. Saisir un reste à faire sans voir l'effet sur l'atterrissage ni sur la marge.
3. Alerter sur un projet et ne pas savoir si l'alerte est arrivée, ni ce qu'elle a produit.
4. Devoir justifier une dérive qu'un import a révélée après coup.

**Motivations.** Être crédible sur ses engagements ; ne pas découvrir un
dépassement trop tard pour agir.

**Comportements.** Travaille par projet, pas par indicateur. Ouvre l'outil
une fois par semaine pour le point, et ponctuellement quand un client
s'inquiète. Ne lit pas un tableau de bord qui ne lui dit pas quoi faire.

**Scénario d'usage — le point hebdomadaire**

| | |
| --- | --- |
| Contexte | Lundi matin, quatre projets à coter. |
| Besoin | Rendre un point juste et utile sans y passer la matinée. |
| Action | Ouvre son accueil, voit ses alertes expliquées, ouvre le projet en dérive, ajuste le reste à faire par lot, cote les quatre axes, demande un arbitrage sur le projet bloqué. |
| Résultat | Point rendu en moins de 10 minutes ; la demande d'arbitrage reste ouverte jusqu'à réponse. |

**Critères de décision.** Rapidité de saisie ; concordance des chiffres avec
ce qu'il sait de son projet ; visibilité de la suite donnée à ses demandes.

**Droits** (`docs/01`) : ses projets seulement, pour la visibilité, la marge,
le reste à faire, le point hebdomadaire et le staffing de ses équipes. Pas
d'accès au coût journalier par profil ni aux finances de l'entité.

## P-002 — Directeur (principal)

**Identité.** Dominique Vasseur, directeur de l'entité : douze projets, une
trentaine de personnes sur deux sites.

> « Je n'ai pas besoin de lire douze points hebdomadaires. J'ai besoin de
> savoir sur quoi on attend une décision de moi, cette semaine. »

**Contexte.** Arbitre à partir de ce qui remonte, c'est-à-dire de ce que les
chefs de projet ont bien voulu écrire. Un projet qui dérive sans que personne
ne le signale reste invisible jusqu'au comité suivant.

**Objectifs**

1. Repérer les projets à traiter parmi les douze, en moins d'une minute (PT-05).
2. Décider sur pièces : chiffres, cause, options et échéance, sans ouvrir chaque projet (ACC-09).
3. Suivre les chiffres clés de l'entité, intercontrat et marge en tête (ACC-12).

**Frustrations**

1. Découvrir une dérive au moment où elle n'est plus rattrapable.
2. Recevoir des analyses rassurantes qui ne collent pas aux chiffres.
3. Devoir reconstituer un total d'entité à partir de fichiers séparés.
4. Ne pas distinguer la charge ferme de la charge provisoire quand il engage une équipe.

**Motivations.** Tenir la marge de l'entité ; ne pas arbitrer à l'aveugle.

**Comportements.** Consulte souvent, saisit peu. Répond à des demandes, en
ouvre rarement. Lit d'abord ce qui est rouge.

**Scénario d'usage — la revue du lundi**

| | |
| --- | --- |
| Contexte | Douze projets, trois en rouge. |
| Besoin | Savoir où il est attendu. |
| Action | Ouvre son accueil : les projets critiques lui sont présentés comme des décisions à prendre, avec cause, options et échéance ; les projets sous contrôle ne sont pas détaillés. |
| Résultat | Trois décisions prises ou renvoyées avec une échéance ; les projets sains n'ont pas coûté d'attention. |

**Critères de décision.** Fiabilité des chiffres ; capacité à voir un rouge
même quand le chef de projet n'a rien écrit (ACC-10) ; absence de détail
inutile sur ce qui va bien.

**Droits** (`docs/01`) : tous les projets, toutes les marges, le coût
journalier par profil, le staffing de toute l'entité, les finances. Ajuste le
reste à faire de façon tracée. Répond aux arbitrages.

## P-003 — Administrateur (secondaire, fonction réduite)

**Identité.** Rôle tenu par le directeur ou par l'auteur pendant le prototype,
sans écran dédié.

**Périmètre.** `docs/01` exclut l'accueil administrateur du prototype :
« l'administration se limite aux comptes et aux imports ». Ce persona n'a donc
ni tableau de bord ni parcours propre.

**Objectifs**

1. Créer et désactiver des comptes locaux avec mot de passe (ACC, `docs/01`).
2. Lancer un import CSV et lire les erreurs ligne par ligne (INT-05).
3. Rejouer un import sans créer de doublon (INT-04).

**Frustrations**

1. Un import qui échoue sans dire quelle ligne est en cause.
2. Des éléments non reliés entre sources qui disparaissent des totaux (INT-01).

**Ce qu'il ne fait pas dans le prototype.** Pas de gestion de rôles fins, pas
de délégation, pas de synchronisation automatique : tout cela est exclu.

## Matrice personas / fonctionnalités

Trois étoiles : critique. Deux : important. Une : utile.

| Fonctionnalité | P-001 Chef de projet | P-002 Directeur | P-003 Administrateur |
| --- | --- | --- | --- |
| Point hebdomadaire (PRJ-11 à PRJ-13) | ★★★ | ★★ | — |
| Reste à faire par lot (PRJ-03) | ★★★ | ★★ | — |
| Fiche projet, dérive et marge (PRJ-02, PRJ-04) | ★★★ | ★★★ | — |
| Accueil avec alertes expliquées (ACC-01 à ACC-06) | ★★★ | ★★★ | — |
| Décisions à prendre (ACC-09) | ★ | ★★★ | — |
| Rouge imposé par les seuils (ACC-10) | ★★ | ★★★ | — |
| Activité à 4 semaines (ACC-11) | ★★ | ★★★ | — |
| Chiffres clés de l'entité (ACC-12) | — | ★★★ | — |
| Dashboard Projets et filtres (DAS-02, DAS-05) | ★★ | ★★★ | — |
| Échéancier de facturation (PRJ-05) | ★★ | ★★★ | — |
| Notes partagées (PRJ-16) | ★★★ | ★★ | — |
| Demande d'arbitrage (PRJ-17) | ★★★ | ★★★ | — |
| Imports CSV (INT-01, INT-04, INT-05) | ★ | ★ | ★★★ |
| Synthèse par l'IA (IA-01, IAG-02) | ★★ | ★ | — |
| API et OpenAPI (API-01 à API-03) | — | — | ★ |

## Anti-personas

| Qui | Pourquoi le prototype ne s'adresse pas à lui |
| --- | --- |
| Contrôleur de gestion | L'accueil finance et le dashboard Finance sont exclus du prototype ; la facturation et les mois clos relèvent du lot 3 de `docs/06`. |
| Responsable du staffing | Le dashboard Staffing est maquetté mais non développé ; seul le résumé à 4 semaines existe, via l'accueil du directeur. |
| Client final | Aucun accès externe n'est prévu, et aucun nom de client réel n'entre dans le dépôt. |
| Responsable des compétences et carrières | Compétences, formation et recrutement sont au lot 4 de `docs/06`, et exigent un module aux droits séparés. |
| Chef de projet d'une autre entité | Les droits sont limités à l'entité ; aucune notion de multi-entité n'existe. |
