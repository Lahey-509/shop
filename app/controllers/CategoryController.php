<?php
/**
 * Catégories de produits : réservé aux responsables (gestionnaire, administrateur).
 * Une seule page : la liste et le formulaire d'ajout sont ensemble ; modification et suppression ont leur page.
 */
class CategoryController
{
    private static function repo()
    {
        return new CategoryRepository(Flight::db());
    }

    private static function findOr404($id)
    {
        $c = self::repo()->find($id);
        if (!$c) {
            Http::notFound("Cette catégorie n'existe pas.");
        }
        return $c;
    }

    private static function renderIndex(array $values, array $errors, $status = 200)
    {
        Http::render('categories/index', [
            'title' => 'Catégories', 'categories' => self::repo()->allWithCount(),
            'values' => $values, 'errors' => $errors,
            'crumbs' => [['Catégories', null]],
        ], $status);
    }

    public static function index()
    {
        Auth::authorize('categories.manage');
        self::renderIndex(['nom' => ''], []);
    }

    public static function store()
    {
        Auth::authorize('categories.manage');
        if (!FormGuard::peek('category_new', input('_once'))) {
            Flash::info('Ce formulaire a déjà été envoyé.');
            Http::redirect('/categories');
        }
        $res = Validator::validateCategory($_POST);
        if (!$res['ok']) {
            self::renderIndex($res['values'], $res['errors'], 422);
            return;
        }
        self::repo()->create($res['values']['nom']);
        FormGuard::consume('category_new', input('_once'));
        Flash::success('La catégorie « ' . $res['values']['nom'] . ' » a été créée.');
        Http::redirect('/categories');
    }

    public static function edit($id)
    {
        Auth::authorize('categories.manage');
        $c = self::findOr404($id);
        Http::render('categories/form', [
            'title' => 'Modifier la catégorie', 'category' => $c, 'values' => ['nom' => $c['nom']], 'errors' => [],
            'crumbs' => [['Catégories', '/categories'], ['Modifier', null]],
        ]);
    }

    public static function update($id)
    {
        Auth::authorize('categories.manage');
        $c = self::findOr404($id);
        $res = Validator::validateCategory($_POST, ['id' => $c['id']]);
        if (!$res['ok']) {
            Http::render('categories/form', [
                'title' => 'Modifier la catégorie', 'category' => $c, 'values' => $res['values'], 'errors' => $res['errors'],
                'crumbs' => [['Catégories', '/categories'], ['Modifier', null]],
            ], 422);
            return;
        }
        self::repo()->update($c['id'], $res['values']['nom']);
        Flash::success('La catégorie a été renommée.');
        Http::redirect('/categories');
    }

    public static function confirmDelete($id)
    {
        Auth::authorize('categories.manage');
        $c = self::findOr404($id);
        Http::render('categories/delete', [
            'title' => 'Supprimer la catégorie', 'category' => $c, 'nbProduits' => self::repo()->countProducts($c['id']),
            'crumbs' => [['Catégories', '/categories'], ['Supprimer', null]],
        ]);
    }

    public static function destroy($id)
    {
        Auth::authorize('categories.manage');
        $c = self::findOr404($id);
        // Règle métier : on ne supprime pas une catégorie qui contient encore des produits
        $nb = self::repo()->countProducts($c['id']);
        if ($nb > 0) {
            Flash::error('Impossible de supprimer « ' . $c['nom'] . ' » : ' . $nb . ' produit(s) y sont rattachés. Déplacez-les ou supprimez-les d\'abord.');
            Http::redirect('/categories');
        }
        self::repo()->delete($c['id']);
        Flash::success('La catégorie « ' . $c['nom'] . ' » a été supprimée.');
        Http::redirect('/categories');
    }
}
