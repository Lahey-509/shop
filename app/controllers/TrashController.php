<?php
/**
 * Corbeille (administrateur uniquement) : les éléments « supprimés » (deleted_at rempli) peuvent être
 * restaurés ou supprimés DÉFINITIVEMENT. Les gestionnaires ne font que la suppression logique.
 *
 * Règle pour les données liées (suppression définitive) : BLOCAGE.
 *  - un client qui a des commandes (même à la corbeille) ne peut pas être purgé ;
 *  - un produit présent dans une ligne de commande ne peut pas être purgé ;
 *  - une commande est purgée avec ses lignes (cascade, car une ligne n'a pas de sens sans sa commande).
 */
class TrashController
{
    /** Liste blanche des entités gérées : jamais de nom de table venant de l'URL. */
    private static $entities = [
        'clients'   => ['table' => 'customers', 'titre' => 'Clients',   'nom' => "trim(COALESCE(prenom, '') || ' ' || nom)"],
        'produits'  => ['table' => 'products',  'titre' => 'Produits',  'nom' => 'nom'],
        'commandes' => ['table' => 'orders',    'titre' => 'Commandes', 'nom' => "'Commande n° ' || id"],
    ];

    private static function entity($type)
    {
        if (!isset(self::$entities[$type])) {
            Http::notFound();
        }
        return self::$entities[$type];
    }

    /** Ligne supprimée logiquement, ou 404. */
    private static function findDeleted($type, $id)
    {
        $e = self::entity($type);
        $st = Flight::db()->prepare('SELECT *, ' . $e['nom'] . ' AS libelle FROM ' . $e['table'] . ' WHERE id = ? AND deleted_at IS NOT NULL');
        $st->execute([(int)$id]);
        $row = $st->fetch();
        if (!$row) {
            Http::notFound("Cet élément n'est pas dans la corbeille.");
        }
        return $row;
    }

    public static function index()
    {
        Auth::authorize('corbeille.manage');
        $type = input('type', 'clients', $_GET);
        $e = self::entity($type);
        $page = max(1, (int)input('page', 1, $_GET));

        $data = Paginator::fetch(
            Flight::db(), '*, ' . $e['nom'] . ' AS libelle',
            'FROM ' . $e['table'] . ' WHERE deleted_at IS NOT NULL', [], 'deleted_at DESC, id DESC', $page
        );
        Http::render('trash/index', [
            'title' => 'Corbeille', 'type' => $type, 'entities' => self::$entities, 'data' => $data,
            'crumbs' => [['Corbeille', null]],
        ]);
    }

    public static function restore($type, $id)
    {
        Auth::authorize('corbeille.manage');
        $row = self::findDeleted($type, $id);
        $pdo = Flight::db();

        try {
            if ($type === 'clients' && !empty($row['email']) && (new CustomerRepository($pdo))->emailExists($row['email'])) {
                throw new RuntimeException('Un autre client utilise maintenant le même e-mail : restauration impossible.');
            }
            if ($type === 'commandes') {
                $c = $pdo->prepare('SELECT deleted_at FROM customers WHERE id = ?');
                $c->execute([$row['customer_id']]);
                if ($c->fetchColumn() !== null) {
                    throw new RuntimeException('Le client de cette commande est à la corbeille : restaurez-le d\'abord.');
                }
            }
            $pdo->exec('BEGIN IMMEDIATE');
            if ($type === 'commandes' && in_array($row['statut'], ['draft', 'validated'], true)) {
                (new OrderService($pdo))->reserveStock($row['id']);   // le stock avait été remis à la suppression
            }
            $pdo->prepare('UPDATE ' . self::$entities[$type]['table'] . ' SET deleted_at = NULL WHERE id = ?')->execute([$row['id']]);
            $pdo->exec('COMMIT');
            Flash::success('« ' . $row['libelle'] . ' » a été restauré.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            Flash::error($e instanceof RuntimeException ? $e->getMessage() : 'La restauration a échoué.');
        }
        Http::redirect('/corbeille?type=' . $type);
    }

    public static function confirmPurge($type, $id)
    {
        Auth::authorize('corbeille.manage');
        $row = self::findDeleted($type, $id);
        Http::render('trash/purge', [
            'title' => 'Suppression définitive', 'type' => $type, 'row' => $row,
            'crumbs' => [['Corbeille', '/corbeille?type=' . $type], ['Suppression définitive', null]],
        ]);
    }

    public static function purge($type, $id)
    {
        Auth::authorize('corbeille.manage');
        $row = self::findDeleted($type, $id);
        try {
            // Les clés étrangères RESTRICT (PRAGMA foreign_keys = ON) refusent la suppression si des données y sont liées
            Flight::db()->prepare('DELETE FROM ' . self::$entities[$type]['table'] . ' WHERE id = ?')->execute([$row['id']]);
            Flash::success('« ' . $row['libelle'] . ' » a été supprimé définitivement.');
        } catch (PDOException $e) {
            Flash::error('Suppression définitive impossible : des données y sont encore liées'
                . ($type === 'clients' ? ' (commandes de ce client).' : ($type === 'produits' ? ' (lignes de commande).' : '.')));
        }
        Http::redirect('/corbeille?type=' . $type);
    }
}
