<?php
/**
 * Produits : consultation pour tous les rôles connectés, gestion réservée aux responsables.
 */
class ProductController
{
    private static function repo()
    {
        return new ProductRepository(Flight::db());
    }

    private static function findOr404($id)
    {
        $p = self::repo()->find($id);
        if (!$p) {
            Http::notFound("Ce produit n'existe pas (ou a été supprimé).");
        }
        return $p;
    }

    private static function formData(array $extra)
    {
        return array_merge(['categories' => (new CategoryRepository(Flight::db()))->all()], $extra);
    }

    public static function index()
    {
        Auth::authorize('produits.view');

        list($sort, $dir, $page) = Http::listParams(array_keys(ProductRepository::$sorts), 'nom', 'asc');
        $q = trim(input('q', '', $_GET));
        $cat = (int)input('categorie', 0, $_GET);
        $stock = input('stock', '', $_GET);
        if (!in_array($stock, ['rupture', 'faible', 'ok'], true)) {
            $stock = '';
        }

        $data = self::repo()->paginate($q, $cat, $stock, $sort, $dir, $page);
        Http::rememberList('produits');

        Http::render('products/index', [
            'title' => 'Produits', 'data' => $data, 'q' => $q, 'cat' => $cat, 'stock' => $stock,
            'sort' => $sort, 'dir' => $dir,
            'categories' => (new CategoryRepository(Flight::db()))->all(),
            'crumbs' => [['Produits', null]],
        ]);
    }

    public static function create()
    {
        Auth::authorize('produits.manage');
        Http::render('products/form', self::formData([
            'title' => 'Nouveau produit', 'product' => null,
            'values' => ['nom' => '', 'category_id' => '', 'prix' => '', 'stock' => '0', 'description' => ''],
            'errors' => [],
            'crumbs' => [['Produits', '/produits'], ['Nouveau produit', null]],
        ]));
    }

    public static function store()
    {
        Auth::authorize('produits.manage');

        if (!FormGuard::peek('product_new', input('_once'))) {
            Flash::info('Ce formulaire a déjà été envoyé : le produit est dans la liste.');
            Http::redirect('/produits');
        }
        $res = Validator::validateProduct($_POST);
        if (!$res['ok']) {
            Http::render('products/form', self::formData([
                'title' => 'Nouveau produit', 'product' => null, 'values' => $res['values'], 'errors' => $res['errors'],
                'crumbs' => [['Produits', '/produits'], ['Nouveau produit', null]],
            ]), 422);
            return;
        }
        self::repo()->create($res['values']);
        FormGuard::consume('product_new', input('_once'));
        Flash::success('Le produit « ' . $res['values']['nom'] . ' » a été créé.');
        Http::redirect('/produits');
    }

    public static function edit($id)
    {
        Auth::authorize('produits.manage');
        $p = self::findOr404($id);
        Http::render('products/form', self::formData([
            'title' => 'Modifier le produit', 'product' => $p,
            'values' => [
                'nom' => $p['nom'], 'category_id' => (string)$p['category_id'], 'prix' => (string)$p['prix'],
                'stock' => (string)$p['stock'], 'description' => (string)$p['description'],
            ],
            'errors' => [],
            'crumbs' => [['Produits', '/produits'], ['Modifier', null]],
        ]));
    }

    public static function update($id)
    {
        Auth::authorize('produits.manage');
        $p = self::findOr404($id);
        $res = Validator::validateProduct($_POST);
        if (!$res['ok']) {
            Http::render('products/form', self::formData([
                'title' => 'Modifier le produit', 'product' => $p, 'values' => $res['values'], 'errors' => $res['errors'],
                'crumbs' => [['Produits', '/produits'], ['Modifier', null]],
            ]), 422);
            return;
        }
        self::repo()->update($p['id'], $res['values']);
        Flash::success('Les modifications du produit ont été enregistrées.');
        Http::redirect(Http::backToList('produits', '/produits'));
    }

    public static function confirmDelete($id)
    {
        Auth::authorize('produits.manage');
        $p = self::findOr404($id);
        Http::render('products/delete', [
            'title' => 'Supprimer le produit', 'product' => $p,
            'crumbs' => [['Produits', '/produits'], ['Supprimer', null]],
        ]);
    }

    public static function destroy($id)
    {
        Auth::authorize('produits.manage');
        $p = self::findOr404($id);
        self::repo()->softDelete($p['id']);
        Flash::success('Le produit « ' . $p['nom'] . ' » a été supprimé. Les anciennes commandes le conservent.');
        Http::redirect(Http::backToList('produits', '/produits'));
    }
}
