# C4 niveau 1 — Contexte

```mermaid
graph TB
    CP["Chef de projet<br/>(P-001)<br/>Saisit, cote, demande"]
    DIR["Directeur<br/>(P-002)<br/>Consulte, arbitre, ajuste"]
    ADM["Administrateur<br/>(P-003)<br/>Comptes et imports"]

    APP["<b>Pilotage de projets</b><br/>Application web Symfony<br/>Dérive, marge, facturation, staffing"]

    IA["Fournisseur d'IA<br/>Rédige une proposition de synthèse<br/>Aucun chiffre"]
    FIC["Fichiers CSV<br/>Exports de gestion, temps,<br/>staffing, facturation"]

    CP -->|"Point hebdomadaire, reste à faire,<br/>notes, demandes d'arbitrage"| APP
    DIR -->|"Lecture, réponses d'arbitrage,<br/>ajustement tracé"| APP
    ADM -->|"Comptes, lancement des imports"| APP

    FIC -->|"Import manuel, format de docs/03"| APP
    APP -->|"Texte anonymisé<br/>(codes au lieu des noms)"| IA
    IA -->|"Proposition de synthèse,<br/>validée par le chef de projet"| APP

    classDef sys fill:#1f6feb,stroke:#0b4fb8,color:#fff
    classDef ext fill:#6e7681,stroke:#484f58,color:#fff
    classDef person fill:#2d333b,stroke:#444c56,color:#fff
    class APP sys
    class IA,FIC ext
    class CP,DIR,ADM person
```

## Lecture

| Élément | Nature | Notes |
| --- | --- | --- |
| Pilotage de projets | Le système | Application unique en modules (ADR-01) |
| Fournisseur d'IA | Externe | Un seul, derrière un point d'accès unique (ADR-07). Reçoit du texte anonymisé, jamais de nom réel (FR-038). Coupable sans arrêter l'application (FR-040). |
| Fichiers CSV | Externe | Import manuel dans le prototype. Le lot 1 de `docs/06` prévoit de les remplacer par un connecteur sans toucher aux calculs (ADR-04). |

## Ce qui n'est pas dans le contexte

Aucune synchronisation automatique avec un outil tiers, aucun envoi d'e-mail,
aucun accès externe ni client final : tout cela est exclu du prototype
(`docs/01`). La connexion par compte d'entreprise viendra plus tard ; le
prototype utilise des comptes locaux avec mot de passe (NFR-008).
