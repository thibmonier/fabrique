<?php

declare(strict_types=1);

namespace App\Web\Api\Contract;

/** Every operation of the API, in one list: a new operation without an entry here fails ContractTest. */
final class OperationCatalog
{
    /** @return list<OperationContract> */
    public static function all(): array
    {
        return [
            new OperationContract(
                'post',
                '/api/login',
                Access::Public,
                [400 => null, 401 => 'Identifiants invalides', 429 => null],
                'Ouvre une session.',
                'Vérifie l\'adresse et le mot de passe d\'un compte local et ouvre une session, portée par un cookie HttpOnly que les autres opérations réutilisent. Au-delà de cinq échecs, la connexion est refusée pendant un temps (NFR-008). Répond le profil et les droits effectifs.',
                'me',
                ['email' => 'camille.roux@example.invalid', 'password' => 'mot-de-passe-fictif'],
            ),
            new OperationContract('post', '/api/logout', Access::Session, [401 => null], 'Ferme la session.', 'Invalide la session côté serveur. Répond 204, sans corps.'),
            new OperationContract('get', '/api/me', Access::Session, [401 => null], 'Profil courant et droits effectifs.', 'Les droits viennent de la table de droits (docs/01), jamais d\'une copie : ils disent ce que les autres opérations accepteront.', 'me'),
            new OperationContract(
                'get',
                '/api/projets',
                Access::Session,
                [401 => null],
                'Liste les projets visibles.',
                'Un chef de projet reçoit les siens, le directeur tous les projets. Chaque projet porte son statut calculé et ses motifs (`indicateurs.statut_calcule`), les mêmes que sur sa fiche. `q` restreint la liste par nom ou client, comme la recherche de l\'écran : il ne peut jamais élargir la liste visible, et `total` et `totaux` portent sur les lignes retournées.',
                'projets',
            ),
            new OperationContract(
                'get',
                '/api/projets/{id}',
                Access::Session,
                [401 => null, 404 => null],
                'Détail d\'un projet et de ses indicateurs.',
                'Vendu, consommé, reste à faire, atterrissage, marges, et statut calculé avec ses motifs. Un chiffre qui ne peut pas être calculé vaut `calculable: false` avec son motif, jamais zéro. Un projet inexistant et un projet d\'un autre chef de projet répondent le même 404.',
                'projet',
                null,
                'Identifiant du projet, par exemple `P001`.',
            ),
            new OperationContract(
                'get',
                '/api/projets/{id}/echeances',
                Access::Session,
                [401 => null, 404 => null],
                'Échéancier d\'un projet.',
                'Les échéances de facturation (à facturer, facturée, encaissée), le facturé, le chiffre d\'affaires produit, le reste à facturer sur le produit et le facturé d\'avance : un facturé qui dépasse le produit donne un reste à zéro et un montant d\'avance, jamais un reste négatif. `alerte` porte la règle, la valeur et le seuil d\'une échéance non facturée en retard, et vaut null sans retard. Un projet inexistant et un projet d\'un autre chef de projet répondent le même 404.',
                'echeancier',
                null,
                'Identifiant du projet, par exemple `P004`.',
            ),
            new OperationContract(
                'get',
                '/api/projets/{id}/staffing',
                Access::Session,
                [401 => null, 404 => null],
                'Staffing prévu d\'un projet sur huit semaines.',
                'Huit semaines à partir de la date de référence. Par semaine : jours fermes, jours provisoires, besoin, et besoin non couvert, somme par profil de (besoin − affecté) quand il est positif ; le provisoire compte comme affecté. `equipe` liste les personnes affectées, avec pour chaque semaine leurs jours fermes, provisoires et d\'absence : une absence ne porte que son nombre de jours, aucun motif n\'est lu ni exposé. `vide` vaut true quand aucune affectation n\'existe sur les huit semaines. Un projet inexistant et un projet d\'un autre chef de projet répondent le même 404.',
                'staffing',
                null,
                'Identifiant du projet, par exemple `P001`.',
            ),
            new OperationContract(
                'put',
                '/api/projets/{id}/lots/{lot}/reste-a-faire',
                Access::Session,
                [400 => null, 401 => null, 404 => null, 409 => null, 422 => null],
                'Saisit le reste à faire d\'un lot.',
                'Enregistre, pour la date du jour et avec votre nom, les jours restant à faire sur un lot ; une saisie d\'un autre jour s\'ajoute à l\'historique, une saisie du même jour remplace celle que vous avez lue. Le chef de projet saisit sur ses projets, le directeur ajuste sur tous : un ajustement fait par le directeur est tracé comme venant de lui. Une valeur négative ou illisible répond 422 en français et la valeur précédente est conservée. `valeur_precedente` est ce que le lot valait pour aujourd\'hui quand vous l\'avez lu (null s\'il n\'avait pas de saisie) : si une autre saisie est passée entre-temps, la réponse est 409 et rien n\'est écrasé. La réponse porte les indicateurs et le statut recalculés. Un projet inexistant et un projet d\'un autre chef de projet répondent le même 404.',
                'reste-a-faire',
                ['jours' => 42.5, 'valeur_precedente' => 28],
                'Identifiant du projet, par exemple `P001`.',
                'Nom du lot, par exemple `Recette` ; un lot encore inconnu du projet est créé par sa première saisie.',
            ),
            new OperationContract(
                'get',
                '/api/accueil/chef-de-projet',
                Access::Session,
                [401 => null],
                'Accueil du chef de projet : alertes, actions de la semaine, indicateurs.',
                'Une alerte par projet qui n\'est pas vert, classée par gravité puis par ancienneté, cinq au plus (`masquees` compte les autres, `liste` mène à la liste des projets). Chaque alerte porte sa règle, sa valeur, son seuil et l\'action qui la résout ; une alerte dont la règle n\'est pas lisible le dit (`regle` : « Règle non lisible », `critere` null) au lieu de disparaître. `a_faire` liste les points hebdomadaires à remplir ; une action sans date a une `echeance` null. `indicateurs` ne porte aucune courbe : l\'historique hebdomadaire qu\'elle demande n\'existe pas. Un chef de projet ne reçoit que ses projets.',
                'accueil',
            ),
            new OperationContract('get', '/api/couts-profils', Access::Director, [401 => null, 403 => null], 'Coût journalier par profil.', 'La donnée la plus sensible du prototype : réservée au directeur.', 'couts-profils'),
            new OperationContract(
                'get',
                '/api/couts/total',
                Access::Session,
                [401 => null, 404 => null],
                'Total du coût des jours passés.',
                'Somme des jours par le coût du profil sur les projets visibles, restreinte par les filtres. Si le total permettrait de déduire le coût d\'une personne, `montant` vaut null, `masque` vaut true et `motif` dit pourquoi : ce n\'est pas une erreur. Un filtre `projet` sur un projet invisible répond 404.',
                'couts-total',
            ),
            new OperationContract(
                'get',
                '/api/anomalies',
                Access::Director,
                [400 => null, 401 => null, 403 => null, 404 => null],
                'Anomalies d\'un import.',
                'Rapport d\'un import, lu par le directeur comme l\'import lui-même : chaque anomalie a un type, un niveau (`bloquante` : la ligne n\'entre dans aucun total ; `toleree` : elle passe avec une réserve), sa ligne ou sa clé, et un message qui nomme la donnée à corriger. `par_type` compte les anomalies par type. Un import sans anomalie répond 200 avec des listes vides ; un import inexistant répond 404, jamais une liste vide ; sans `import`, 400.',
                'anomalies',
            ),
            new OperationContract('post', '/api/imports', Access::Director, [400 => null, 401 => null, 403 => null, 422 => null]),
            new OperationContract('get', '/api/imports/{id}', Access::Director, [401 => null, 403 => null, 404 => null], idDescription: 'Référence de l\'import, par exemple `IMP-0042`.'),
        ];
    }
}
