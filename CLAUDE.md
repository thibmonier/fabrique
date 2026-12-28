# Pilotage de projets

Prototype destiné à devenir la v0. Le périmètre est réduit, pas la qualité.

## Sources à lire

- Périmètre et exigences : `docs/01-specification-prototype.md`
- Formules, seuils, statuts : `docs/02-regles-de-calcul.md`
- Données et imports : `docs/03-donnees.md`
- Interface : `docs/04-design-system.md`, `design/theme.css`, `design/maquettes/`
- Technique : `docs/05-architecture.md`
- Suite prévue, à ne pas développer : `docs/06-cible.md`

En cas de contradiction, la spécification l'emporte sur la maquette. Signaler la contradiction au lieu de choisir en silence.

## Règles non négociables

1. **Données fictives uniquement.** Aucun nom d'entreprise, de client ou de personne réelle, aucun export réel, aucun secret dans le dépôt.
2. **Aucun code copié d'un autre projet**, sauf dépendance publique déclarée avec sa licence.
3. **Une évolution modifie d'abord la spécification, puis le code.**
4. **Rien hors périmètre.** Une idée utile va dans `docs/06-cible.md`.
5. **Les droits sont vérifiés côté serveur**, à l'identique pour l'écran, l'API et les exports.
6. **Aucun chiffre ne vient d'un modèle d'IA.** L'application calcule, l'IA rédige.

## Façon de travailler

- Citer la référence de l'exigence (PRJ-02, ACC-10…) dans chaque récit, test et commit.
- Écrire les tests des règles de calcul avant le code. Référence : `data/resultats_attendus.json`.
- Une règle de calcul existe à un seul endroit ; écrans, API et exports l'appellent.
- Comparer chaque écran à sa maquette, en thème clair et sombre.
- Ne pas committer ni pousser sans demande.

## Chiffres communiqués

Règle de méthode du 27/12/2026. Tout chiffre communiqué porte quatre éléments : sa **valeur**, son **unité de compte** (propre ou partage), son **périmètre** (Fabrique ou la machine) et **la commande ou le fichier qui le produit**.

Elle vient des quatre rectifications du sprint 4 : « 27 Go » d'images, « 26,72 Go » de cache attribués à tort, « 2 Go » pour `fabrique-dev` et « 26 tâches sur 26 ». Mesure au sprint 5 : zéro rectification après coup.

## Langues

- Code, commentaires techniques et commits : anglais.
- Interface, documentation et messages d'erreur : français.

## Définition de terminé

- Tests verts, y compris ceux des droits.
- Fonction disponible par l'API et décrite dans OpenAPI.
- Écran conforme à la maquette, utilisable au clavier.
- Cas vides, en erreur et données manquantes traités.
