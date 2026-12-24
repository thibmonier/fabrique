# US-008 — Connexion et droits des deux profils, écran et API

| | |
| --- | --- |
| Epic | EPIC-001 |
| Persona | P-001 Chef de projet |
| Points | 8 |
| MoSCoW | Must |
| Sprint | sprint-1 |

## Card

> En tant que **chef de projet**,
> je veux **n'accéder qu'à mes projets, à l'écran comme par l'API**,
> afin de **que la confidentialité ne dépende pas de l'écran par lequel on passe**.

## Conversation

Questions ouvertes, à trancher avec le Product Owner :

- La limitation des tentatives se compte-t-elle par compte, par adresse, ou les deux ?

## Confirmation — critères d'acceptation

### Scénario nominal

```gherkin
Fonctionnalité: Droits des deux profils
  Scénario: Un chef de projet ne voit que ses projets
    Étant donné que je suis le chef de projet C01
    Quand je demande la liste des projets
    Alors je ne reçois que les projets dont je suis chef de projet
    Et mes totaux ne portent que sur ces projets
```

### Scénarios alternatifs

```gherkin
Scénario: Le directeur voit tout
    Étant donné que je suis directeur
    Quand je demande la liste des projets
    Alors je reçois les douze projets
    Et le coût journalier par profil m'est accessible
```

```gherkin
Scénario: Mêmes droits par l'API et par l'écran
    Étant donné une opération refusée à l'écran pour mon profil
    Quand je tente la même opération par l'API
    Alors elle est refusée de la même façon
```

### Scénarios d'erreur

```gherkin
Scénario: Projet d'un autre chef de projet
    Étant donné un projet dont je ne suis pas chef de projet
    Quand je le demande par l'API
    Alors la réponse est 404 et non 403
    Et elle ne révèle pas l'existence du projet
```

```gherkin
Scénario: Total déductible du coût d'une personne
    Étant donné un filtre ne laissant qu'une seule personne dans un total de coût
    Quand je demande ce total
    Alors il est masqué
    Et le motif du masquage est indiqué
```

## Critères par couche

| Couche | Critère |
| --- | --- |
| Interface | Écran de connexion, redirection vers l'accueil du profil, actions interdites absentes |
| API | POST /api/login, GET /api/me, et le filtrage appliqué à toutes les listes et tous les totaux |
| Persistance | `utilisateur`, `role`, `journal` ; mot de passe haché |

## Notes techniques

- Tout ce qui n'est pas explicitement autorisé est refusé (NFR-005).
- Le tableau de droits de docs/01 est la source : il se traduit, il ne se réinterprète pas.
- Le filtrage s'applique aussi aux agrégats, pas seulement aux listes (architecture/security.md).
- 404 plutôt que 403 sur un projet non possédé, pour ne pas révéler le portefeuille.
- Matrice de test : chaque opération × deux rôles × projet possédé ou non × non authentifié.

## Dépendances

| Sens | Stories |
| --- | --- |
| Bloquée par | US-001 |
| Bloque | US-009, US-010, US-027 |

## INVEST

| Critère | État |
| --- | --- |
| Independent | Dépend de US-001 |
| Negotiable | Oui — la conversation ci-dessus reste ouverte |
| Valuable | Les droits sont la seule exigence que le projet déclare non négociable pour chaque écran, API et export. |
| Estimable | Oui — 8 points |
| Sized | Oui — 8 ≤ 8 |
| Testable | Oui — 5 critères d'acceptation en Gherkin |

## Traceability

**Implements**: {FR-028, NFR-004, NFR-005, NFR-006, NFR-008}

**Tech Spec**: § 7 Sécurité, architecture/security.md
