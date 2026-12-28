# Règles de calcul

Chaque indicateur a une seule formule, utilisée par les écrans, l'API et les exports.

## Conventions

- Date de référence du jeu fictif : **lundi 18 janvier 2027**, semaine 3.
- Le consommé additionne les temps des semaines commencées **avant** la date de référence.
- Le reste à faire retenu est la dernière saisie, tous lots confondus.
- Les seuils se comparent sur la valeur non arrondie. L'arrondi ne sert qu'à l'affichage : une décimale pour les pourcentages.
- Montants : entiers en centimes ou décimaux exacts, jamais de nombres flottants.

## Projet

| Indicateur | Formule |
| --- | --- |
| Atterrissage | Consommé + reste à faire |
| Dérive | Atterrissage ÷ jours vendus − 1 |
| Avancement | Consommé ÷ atterrissage |
| CA produit | Montant du contrat × avancement |
| Coût | Σ jours × coût journalier du profil |
| Marge vendue | (Montant − coût des jours vendus) ÷ montant |
| Marge à terminaison | (Montant − coût du consommé − coût du reste à faire) ÷ montant |
| Marge perdue | (Atterrissage − jours vendus) × coût journalier |
| Facturé | Σ échéances facturées ou encaissées |
| Reste à facturer sur le produit | CA produit − facturé, si positif |
| Facturé d'avance | Facturé − CA produit, si positif |

Dans le jeu fictif, tous les profils coûtent 410 € par jour. C'est volontaire : les résultats se vérifient à la main. Le code doit gérer un coût différent par profil.

Le reste à faire est saisi par lot, sans profil. Il est valorisé au coût journalier moyen du projet. Avec des coûts différents par profil, la moyenne sera pondérée par le consommé du projet. Point à confirmer avant de sortir du jeu fictif.

### Exemple : Portail adhérents (P001)

| Donnée | Calcul | Résultat |
| --- | --- | --- |
| Atterrissage | 214 + 146 | 360 jours |
| Dérive | 360 ÷ 320 − 1 | +12,5 % |
| Marge vendue | (204 800 − 320 × 410) ÷ 204 800 | 35,9 % |
| Marge à terminaison | (204 800 − 360 × 410) ÷ 204 800 | 27,9 % |
| Marge perdue | 40 × 410 | 16 400 € |
| Statut | Dérive supérieure à 10 % | Rouge |

## Entité

| Indicateur | Formule |
| --- | --- |
| Dérive totale | Σ atterrissages ÷ Σ jours vendus − 1 |
| Marge totale | (Σ montants − Σ coûts) ÷ Σ montants, jamais la moyenne des marges |
| Carnet de commandes | Σ montant × (1 − avancement) |
| Taux d'intercontrat | Personnes sans mission ÷ (personnes facturables − personnes en congés) |
| Intercontrat sur plusieurs semaines | Σ sans mission ÷ Σ disponibles, jamais la moyenne des taux |
| Besoin non couvert | Σ par projet, semaine et profil de (besoin − affecté), si positif |

Un besoin non couvert est **critique** dès le premier jour : la semaine manque de personnes, et aucune marge ne rattrape un jour non staffé. Les maquettes validées le 24/12/2026 l'écrivent dans la couleur critique ; la couleur d'avertissement y est réservée au sur-effectif, qui annonce de l'intercontrat. Un besoin couvert est une valeur neutre et ne reçoit aucune couleur.

Classement d'une personne pour une semaine, dans cet ordre : en congés si 5 jours d'absence, ferme si au moins une affectation ferme, provisoire si seulement des affectations provisoires, sans mission sinon.

Simplification assumée : le taux d'intercontrat compte des personnes entières. L'outil complet le calculera en jours pour traiter les temps partiels et les absences de quelques jours.

## Écart de marge et part facturée

Ces deux règles s'appliquent à la fiche projet comme à l'accueil. Elles appartiennent au module Pilotage, comme toute règle de calcul : l'écran, l'API et les exports les appellent.

| Indicateur | Entrées | Formule | Unité |
| --- | --- | --- | --- |
| Écart de marge (projet) | Marge vendue et marge à terminaison du projet | Marge vendue − marge à terminaison | Points de pourcentage |
| Écart de marge (ensemble de projets) | Marge totale vendue et marge totale à terminaison (« Entité ») | Marge totale vendue − marge totale à terminaison | Points de pourcentage |
| Part facturée (projet) | Facturé (Σ échéances facturées ou encaissées), montant du contrat | Facturé ÷ montant du contrat | Pourcentage |
| Part facturée (ensemble de projets) | Facturé et montant de chaque projet | Σ facturé ÷ Σ montants, jamais la moyenne des parts | Pourcentage |

L'écart est positif quand la marge à terminaison est inférieure à la marge vendue. C'est la valeur que le critère de statut « Écart entre marge vendue et marge à terminaison » compare à ses seuils. À l'affichage, il s'écrit comme la variation qu'il représente : « −8,0 points » pour une perte, « +2,0 points » pour un gain, sans signe quand il vaut 0,0.

**Arrondi.** Le calcul et la comparaison aux seuils portent sur les valeurs exactes. L'écart se calcule sur les deux marges non arrondies, jamais sur les marges affichées. Seul l'affichage arrondit, à une décimale.

| Cas limite | Résultat attendu |
| --- | --- |
| Une des deux marges est « non calculable » | Écart « non calculable », avec le motif de la marge manquante ; jamais zéro |
| Montant du contrat absent, nul ou négatif | Aucune division : marges, écart et part facturée « non calculables », motif « montant du contrat absent ou nul » |
| Aucune échéance facturée ou encaissée | Facturé de 0 €, part facturée de 0 % : ce n'est pas une donnée manquante |
| Facturé supérieur au montant du contrat | Part supérieure à 100 %, affichée telle quelle, sans plafond |
| Ensemble dont un projet n'a pas de montant de contrat | Part facturée « non calculable » : une somme partielle serait fausse |
| Ensemble vide | « Non calculable », jamais zéro |

Valeurs attendues sur le jeu fictif, calculées depuis `data/projets.csv` (montants, jours vendus) et `data/resultats_attendus.json` (facturé, atterrissage), au coût de 410 € par jour :

| Périmètre | Facturé ÷ contrat | Part facturée | Écart de marge |
| --- | --- | --- | --- |
| P001 | 122 880 € ÷ 204 800 € | 60,0 % | 8,0 points |
| Projets de C01 (P001 à P004) | 379 550 € ÷ 646 400 € | 58,7 % | 3,0 points |
| Les 12 projets | 1 094 920 € ÷ 2 010 400 € | 54,5 % | 2,7 points |

## Statut d'un projet

Le statut est le plus grave des critères ci-dessous. Il est recalculé à chaque import et à chaque saisie.

| Critère | Orange | Rouge |
| --- | --- | --- |
| Dérive | Plus de 5 % | Plus de 10 % |
| Écart entre marge vendue et marge à terminaison | Plus de 3 points | Plus de 8 points |
| Échéance non facturée | Plus de 5 jours de retard | Plus de 15 jours de retard |
| Reste à faire non actualisé | Plus de 2 semaines | Plus de 4 semaines |
| Consommé supérieur au vendu | Sans objet | Immédiat |
| Point hebdomadaire manquant | 1 semaine | 2 semaines |

Le point hebdomadaire manquant produit une relance, mais ne change pas la santé du projet. Tous les autres critères la changent.

La saisie du chef de projet peut aggraver un statut, jamais l'améliorer en dessous de ce que donnent les seuils.

Le taux d'intercontrat d'une semaine passe à l'orange au-delà de 10 % et au rouge au-delà de 15 %.

Les seuils sont des paramètres, pas des constantes dans le code.

### Mesure des critères

Les valeurs ci-dessous précisent comment chaque critère est mesuré. Une limite « plus de » est exclusive : une dérive de 10 % exactement est orange. La limite du point hebdomadaire est atteinte (« 1 semaine », « 2 semaines »).

| Critère | Valeur mesurée |
| --- | --- |
| Dérive | Dérive de l'atterrissage, en pourcentage des jours vendus |
| Écart entre marge vendue et marge à terminaison | Marge vendue moins marge à terminaison, en points de pourcentage |
| Échéance non facturée | Jours écoulés depuis la plus ancienne échéance dont la date est dépassée et dont l'état est « à facturer » ; zéro s'il n'y en a pas |
| Reste à faire non actualisé | Jours écoulés depuis la dernière saisie de reste à faire, divisés par sept ; sans saisie, le critère est non évaluable (motif : reste à faire absent) |
| Consommé supérieur au vendu | Consommé comparé aux jours vendus ; rouge au-delà, sans palier orange ; non évaluable quand les jours vendus manquent |
| Point hebdomadaire manquant | Semaines entières écoulées sans point publié, la semaine de la date de référence n'étant pas encore échue ; sans aucun point, elles se comptent depuis la première semaine de temps saisi, et un projet sans temps saisi n'attend pas son premier point |

Le statut est le plus grave des critères évaluables, et jamais en dessous de ce que les données manquantes imposent (orange quand une correction est demandée). Un critère non évaluable est signalé avec son motif ; il n'est jamais compté comme vert. Le point hebdomadaire manquant est évalué et affiché comme une relance, mais il ne participe pas au statut.

Les seuils se changent dans `config/packages/pilotage.yaml`. Le module Pilotage les reçoit en argument et ne lit jamais la configuration.

## Valeurs non calculables

Une règle qui manque de données rend « non calculable » **comme valeur de retour**,
jamais une exception ni un zéro. Un zéro est un chiffre faux présenté comme vrai :
une marge de 0 % et une marge inconnue se lisent de la même façon à l'écran, et
c'est exactement la confusion que cet outil existe pour supprimer. Chaque valeur
non calculable porte le motif qui l'explique, affiché comme une demande de
correction.

**Un coût journalier manquant est une alerte, pas une panne.** Si un temps est
saisi pour un profil dont le coût journalier est absent, le calcul ne lève pas
d'erreur et ne valorise pas à zéro : il rend « non calculable » et demande la
correction du référentiel des coûts. L'écran et l'API répondent normalement et
montrent la demande. Seules les trois marges sont touchées, car elles seules
valorisent des jours ; l'atterrissage, la dérive, l'avancement et le CA produit
se calculent en jours et gardent leur valeur.

Un trou dans les données est une information à faire remonter, pas un incident
technique à infliger à l'utilisateur.

Trois formules ont besoin des jours vendus : la dérive, la marge vendue et la
marge perdue. La marge vendue divise par le montant du contrat, et la marge
perdue ne divise pas, mais toutes trois valorisent les jours vendus ; aucune
n'a de sens quand ce nombre est inconnu, nul ou négatif.

## Cas limites à tester

| Cas | Résultat attendu |
| --- | --- |
| Dérive de 10 % exactement | Orange |
| Jours vendus à zéro, absents ou négatifs | Dérive, marge vendue et marge perdue « non calculables », orange, demande de correction |
| Aucun temps saisi sur le projet | Marges « non calculables », faute de coût moyen ; le projet ne devient pas orange pour autant |
| Un temps saisi dont le profil n'a pas de coût journalier | Les trois marges « non calculables », **orange, demande de correction** ; jamais d'erreur technique |
| Aucun reste à faire saisi | Atterrissage « non calculable », orange, demande de saisie |
| Consommé nul et reste à faire nul | Avancement de 0 %, sans division par zéro |
| Consommé supérieur au vendu | Rouge, même si le reste à faire est nul |
| Toute l'équipe en congés | Taux d'intercontrat « sans objet » |
| Seuil franchi sans demande du chef de projet | Rouge, avec « Aucune analyse du chef de projet » |
| Projet redevenu sous le seuil | Statut amélioré au recalcul suivant, historique conservé |

Les fichiers de `data/cas-limites/` couvrent les principaux.
