<?php
/**
 * Clients : liste (recherche, filtre, tri, pagination), détail, création, modification, suppression.
 * Chaque action commence par Auth::authorize(...) : le droit est contrôlé sur CHAQUE route,
 * pas seulement en masquant des boutons dans les vues.
 */
class CustomerController
{
    private static function repo()
    {
        return new CustomerRepository(Flight::db());
    }

    /** Charge un client ou affiche la page 404 (identifiant inexistant ou supprimé). */
    private static function findOr404($id)
    {
        $c = self::repo()->find($id);
        if (!$c) {
            Http::notFound("Ce client n'existe pas (ou a été supprimé).");
        }
        return $c;
    }

    private static function emptyValues()
    {
        return ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'adresse' => ''];
    }

    // ------------------------------------------------------------ Liste
    public static function index()
    {
        Auth::authorize('clients.view');

        list($sort, $dir, $page) = Http::listParams(array_keys(CustomerRepository::$sorts), 'created_at', 'desc');
        $q = trim(input('q', '', $_GET));
        $filtre = input('filtre', '', $_GET);
        if (!in_array($filtre, ['avec', 'sans'], true)) {
            $filtre = '';
        }

        $data = self::repo()->paginate($q, $filtre, $sort, $dir, $page);
        Http::rememberList('clients');

        Http::render('clients/index', [
            'title' => 'Clients', 'data' => $data, 'q' => $q, 'filtre' => $filtre,
            'sort' => $sort, 'dir' => $dir,
            'crumbs' => [['Clients', null]],
        ]);
    }

    // ------------------------------------------------------------ Détail
    public static function show($id)
    {
        Auth::authorize('clients.view');
        $c = self::findOr404($id);
        $orders = (new OrderRepository(Flight::db()))->forCustomer($c['id']);

        Http::render('clients/show', [
            'title' => trim($c['prenom'] . ' ' . $c['nom']), 'customer' => $c, 'orders' => $orders,
            'back' => Http::backToList('clients', '/clients'),
            'crumbs' => [['Clients', '/clients'], [trim($c['prenom'] . ' ' . $c['nom']), null]],
        ]);
    }

    // ------------------------------------------------------------ Création
    public static function create()
    {
        Auth::authorize('clients.create');
        Http::render('clients/form', [
            'title' => 'Nouveau client', 'customer' => null, 'values' => self::emptyValues(), 'errors' => [],
            'crumbs' => [['Clients', '/clients'], ['Nouveau client', null]],
        ]);
    }

    public static function store()
    {
        Auth::authorize('clients.create');

        if (!FormGuard::peek('customer_new', input('_once'))) {
            Flash::info('Ce formulaire a déjà été envoyé : le client est dans la liste.');
            Http::redirect('/clients');
        }

        $res = Validator::validateCustomer($_POST);
        if (!$res['ok']) {
            Http::render('clients/form', [
                'title' => 'Nouveau client', 'customer' => null, 'values' => $res['values'], 'errors' => $res['errors'],
                'crumbs' => [['Clients', '/clients'], ['Nouveau client', null]],
            ], 422);
            return;
        }

        $id = self::repo()->create($res['values']);
        FormGuard::consume('customer_new', input('_once'));
        Flash::success('Le client « ' . $res['values']['nom'] . ' » a été créé.');
        Http::redirect('/clients/' . $id);
    }

    // ------------------------------------------------------------ Modification
    public static function edit($id)
    {
        Auth::authorize('clients.edit');
        $c = self::findOr404($id);
        Http::render('clients/form', [
            'title' => 'Modifier le client', 'customer' => $c,
            'values' => [
                'nom' => $c['nom'], 'prenom' => (string)$c['prenom'], 'email' => (string)$c['email'],
                'telephone' => $c['telephone'], 'adresse' => (string)$c['adresse'],
            ],
            'errors' => [],
            'crumbs' => [['Clients', '/clients'], [trim($c['prenom'] . ' ' . $c['nom']), '/clients/' . $c['id']], ['Modifier', null]],
        ]);
    }

    public static function update($id)
    {
        Auth::authorize('clients.edit');
        $c = self::findOr404($id);

        $res = Validator::validateCustomer($_POST, ['id' => $c['id']]);
        if (!$res['ok']) {
            Http::render('clients/form', [
                'title' => 'Modifier le client', 'customer' => $c, 'values' => $res['values'], 'errors' => $res['errors'],
                'crumbs' => [['Clients', '/clients'], [trim($c['prenom'] . ' ' . $c['nom']), '/clients/' . $c['id']], ['Modifier', null]],
            ], 422);
            return;
        }

        self::repo()->update($c['id'], $res['values']);
        Flash::success('Les modifications ont été enregistrées.');
        Http::redirect('/clients/' . $c['id']);
    }

    // ------------------------------------------------------------ Suppression (avec confirmation)
    /** Page de confirmation : rien n'est supprimé par un simple lien (GET). */
    public static function confirmDelete($id)
    {
        Auth::authorize('clients.delete');
        $c = self::findOr404($id);
        Http::render('clients/delete', [
            'title' => 'Supprimer le client', 'customer' => $c,
            'nbCommandes' => self::repo()->countOrders($c['id']),
            'crumbs' => [['Clients', '/clients'], [trim($c['prenom'] . ' ' . $c['nom']), '/clients/' . $c['id']], ['Supprimer', null]],
        ]);
    }

    public static function destroy($id)
    {
        Auth::authorize('clients.delete');
        $c = self::findOr404($id);
        self::repo()->softDelete($c['id']);
        Flash::success('Le client « ' . $c['nom'] . ' » a été supprimé. Ses commandes sont conservées dans l\'historique.');
        Http::redirect(Http::backToList('clients', '/clients'));
    }
}
