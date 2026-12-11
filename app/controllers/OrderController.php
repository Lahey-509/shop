<?php
/**
 * Commandes. Règles de droits :
 *  - Utilisateur : voit et modifie uniquement SES commandes, et seulement tant qu'elles sont « draft » ;
 *    il ne peut pas annuler ;
 *  - Gestionnaire / Administrateur : toutes les commandes, annulation et suppression comprises.
 * Le contrôle de propriété est refait côté serveur à chaque action (jamais seulement dans la vue).
 */
class OrderController
{
    private static function repo()
    {
        return new OrderRepository(Flight::db());
    }

    private static function service()
    {
        return new OrderService(Flight::db());
    }

    /** Commande existante ET visible par l'utilisateur courant, sinon 404 / 403. */
    private static function findOr404($id)
    {
        $o = self::repo()->find($id);
        if (!$o) {
            Http::notFound("Cette commande n'existe pas (ou a été supprimée).");
        }
        if (!Auth::canSeeOrder($o)) {
            Http::forbidden("Cette commande ne vous appartient pas.");
        }
        return $o;
    }

    private static function formData(array $extra)
    {
        $pdo = Flight::db();
        return array_merge([
            'customers' => (new CustomerRepository($pdo))->allActive(),
            'products'  => (new ProductRepository($pdo))->allActive(),
            'order'     => null,
        ], $extra);
    }

    /** Relit les lignes saisies (pour réafficher le formulaire après une erreur). */
    private static function rowsFromPost()
    {
        $rows = [];
        $pids = is_array($_POST['product_id'] ?? null) ? array_values($_POST['product_id']) : [];
        $qtys = is_array($_POST['quantite'] ?? null) ? array_values($_POST['quantite']) : [];
        foreach ($pids as $i => $pid) {
            $rows[] = ['product_id' => is_string($pid) ? $pid : '', 'quantite' => is_string($qtys[$i] ?? null) ? $qtys[$i] : '1'];
        }
        return $rows ?: [['product_id' => '', 'quantite' => '1']];
    }

    // ------------------------------------------------------------ Liste
    public static function index()
    {
        Auth::authorize('commandes.view');

        list($sort, $dir, $page) = Http::listParams(array_keys(OrderRepository::$sorts), 'created_at', 'desc');
        $filters = [
            'q'           => trim(input('q', '', $_GET)),
            'statut'      => input('statut', '', $_GET),
            'customer_id' => (int)input('client', 0, $_GET),
            'categorie'   => (int)input('categorie', 0, $_GET),
            'date_from'   => input('du', '', $_GET),
            'date_to'     => input('au', '', $_GET),
            'owner_id'    => Auth::can('commandes.view_all') ? 0 : Auth::id(),
        ];

        $repo = self::repo();
        $data = $repo->paginate($filters, $sort, $dir, $page);
        Http::rememberList('commandes');

        Http::render('orders/index', [
            'title' => 'Commandes', 'data' => $data, 'f' => $filters,
            'sort' => $sort, 'dir' => $dir,
            'revenue' => $repo->revenue($filters),
            'categories' => (new CategoryRepository(Flight::db()))->all(),
            'customerFilter' => $filters['customer_id'] > 0 ? (new CustomerRepository(Flight::db()))->find($filters['customer_id']) : null,
            'onlyMine' => $filters['owner_id'] > 0,
            'crumbs' => [['Commandes', null]],
        ]);
    }

    // ------------------------------------------------------------ Détail
    public static function show($id)
    {
        Auth::authorize('commandes.view');
        $o = self::findOr404($id);
        Http::render('orders/show', [
            'title' => 'Commande n° ' . $o['id'], 'order' => $o, 'lines' => self::repo()->lines($o['id']),
            'canEdit' => Auth::canEditOrder($o),
            'back' => Http::backToList('commandes', '/commandes'),
            'crumbs' => [['Commandes', '/commandes'], ['Commande n° ' . $o['id'], null]],
        ]);
    }

    // ------------------------------------------------------------ Création
    public static function create()
    {
        Auth::authorize('commandes.create');
        $pre = (int)input('client', 0, $_GET);
        Http::render('orders/form', self::formData([
            'title' => 'Nouvelle commande',
            'values' => ['customer_id' => $pre > 0 ? (string)$pre : '', 'note' => '', 'statut' => 'draft'],
            'lignes' => [['product_id' => '', 'quantite' => '1']],
            'errors' => [], 'choices' => [],
            'crumbs' => [['Commandes', '/commandes'], ['Nouvelle commande', null]],
        ]));
    }

    public static function store()
    {
        Auth::authorize('commandes.create');

        if (!FormGuard::peek('order_new', input('_once'))) {
            Flash::info('Ce formulaire a déjà été envoyé : la commande est dans la liste.');
            Http::redirect('/commandes');
        }

        $svc = self::service();
        list($errors, $customerId, $lignes) = $svc->validate($_POST);
        $note = mb_substr(trim(input('note')), 0, 500);

        if (empty($errors)) {
            try {
                $id = $svc->create($customerId, Auth::id(), $lignes, $note);
                FormGuard::consume('order_new', input('_once'));
                Flash::success('La commande n° ' . $id . ' a été enregistrée (brouillon).');
                Http::redirect('/commandes/' . $id);
            } catch (RuntimeException $e) {
                // Erreur métier (ex. stock insuffisant) : le message est destiné à l'utilisateur
                $errors['lignes'] = $e->getMessage();
            }
        }

        Http::render('orders/form', self::formData([
            'title' => 'Nouvelle commande',
            'values' => ['customer_id' => input('customer_id'), 'note' => $note, 'statut' => 'draft'],
            'lignes' => self::rowsFromPost(), 'errors' => $errors, 'choices' => [],
            'crumbs' => [['Commandes', '/commandes'], ['Nouvelle commande', null]],
        ]), 422);
    }

    // ------------------------------------------------------------ Modification (lignes, statut, note)
    private static function editable($id)
    {
        Auth::authorize('commandes.edit');
        $o = self::findOr404($id);
        if (!Auth::canEditOrder($o)) {
            Http::forbidden("Vous ne pouvez plus modifier cette commande.");
        }
        return $o;
    }

    /** Statuts proposables : le statut actuel + transitions permises (« annulée » seulement pour un responsable). */
    private static function statutChoices(array $o)
    {
        $choices = array_merge([$o['statut']], OrderService::$transitions[$o['statut']] ?? []);
        if (!Auth::can('commandes.cancel')) {
            $choices = array_values(array_diff($choices, ['cancelled']));
        }
        return $choices;
    }

    private static function crumbsEdit(array $o)
    {
        return [['Commandes', '/commandes'], ['Commande n° ' . $o['id'], '/commandes/' . $o['id']], ['Modifier', null]];
    }

    public static function edit($id)
    {
        $o = self::editable($id);
        $lignes = [];
        foreach (self::repo()->lines($o['id']) as $l) {
            $lignes[] = ['product_id' => (string)$l['product_id'], 'quantite' => (string)$l['quantite']];
        }
        Http::render('orders/form', self::formData([
            'title' => 'Modifier la commande n° ' . $o['id'], 'order' => $o,
            'values' => ['customer_id' => (string)$o['customer_id'], 'note' => (string)$o['note'], 'statut' => $o['statut']],
            'lignes' => $lignes ?: [['product_id' => '', 'quantite' => '1']], 'errors' => [],
            'choices' => self::statutChoices($o), 'crumbs' => self::crumbsEdit($o),
        ]));
    }

    public static function update($id)
    {
        $o = self::editable($id);
        $svc = self::service();
        $new = input('statut', $o['statut']);
        $note = mb_substr(trim(input('note')), 0, 500);
        $errors = [];
        $lignes = null;

        // Le statut doit être une transition permise ET autorisée pour ce rôle : on ne fait pas confiance au formulaire
        if (!in_array($new, self::statutChoices($o), true) || !$svc->canTransition($o['statut'], $new)) {
            $errors['statut'] = 'Ce changement de statut n\'est pas autorisé.';
        }
        // Les lignes ne sont modifiables que pour un brouillon qui n'est pas annulé
        if ($o['statut'] === 'draft' && $new !== 'cancelled') {
            list($lerr, , $lignes) = $svc->validate($_POST, false);
            $errors = array_merge($errors, $lerr);
        }

        if (empty($errors)) {
            try {
                $svc->update($o, $new, $note, $lignes);
                Flash::success('La commande n° ' . $o['id'] . ' a été mise à jour (' . statut_label($new) . ').');
                Http::redirect('/commandes/' . $o['id']);
            } catch (RuntimeException $e) {
                $errors['lignes'] = $e->getMessage();
            }
        }

        Http::render('orders/form', self::formData([
            'title' => 'Modifier la commande n° ' . $o['id'], 'order' => $o,
            'values' => ['customer_id' => (string)$o['customer_id'], 'note' => $note, 'statut' => $new],
            'lignes' => self::rowsFromPost(), 'errors' => $errors,
            'choices' => self::statutChoices($o), 'crumbs' => self::crumbsEdit($o),
        ]), 422);
    }

    // ------------------------------------------------------------ Suppression (mise à la corbeille)
    public static function confirmDelete($id)
    {
        Auth::authorize('commandes.delete');
        $o = self::findOr404($id);
        Http::render('orders/delete', [
            'title' => 'Supprimer la commande', 'order' => $o,
            'crumbs' => [['Commandes', '/commandes'], ['Commande n° ' . $o['id'], '/commandes/' . $o['id']], ['Supprimer', null]],
        ]);
    }

    public static function destroy($id)
    {
        Auth::authorize('commandes.delete');
        $o = self::findOr404($id);
        self::service()->delete($o);
        Flash::success('La commande n° ' . $o['id'] . ' a été mise à la corbeille.');
        Http::redirect(Http::backToList('commandes', '/commandes'));
    }
}
