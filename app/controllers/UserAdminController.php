<?php
/**
 * Administration des comptes (réservé à l'administrateur) : changer un rôle, activer / désactiver.
 * Le rôle est lu dans la liste blanche ci-dessous : une valeur inventée dans le formulaire est refusée.
 */
class UserAdminController
{
    private static $roles = ['utilisateur', 'gestionnaire', 'administrateur'];

    private static function repo()
    {
        return new UserRepository(Flight::db());
    }

    private static function findOr404($id)
    {
        $u = self::repo()->find($id);
        if (!$u) {
            Http::notFound("Ce compte n'existe pas.");
        }
        return $u;
    }

    public static function index()
    {
        Auth::authorize('utilisateurs.manage');

        list($sort, $dir, $page) = Http::listParams(['nom', 'email', 'role', 'created_at'], 'created_at', 'desc');
        $q = trim(input('q', '', $_GET));
        $data = self::repo()->paginate($q, $sort, $dir, $page);
        Http::rememberList('users');

        Http::render('users/index', [
            'title' => 'Comptes utilisateurs', 'data' => $data, 'q' => $q, 'sort' => $sort, 'dir' => $dir,
            'roles' => self::$roles, 'crumbs' => [['Comptes', null]],
        ]);
    }

    public static function setRole($id)
    {
        Auth::authorize('utilisateurs.manage');
        $u = self::findOr404($id);
        $role = input('role');

        if ((int)$u['id'] === Auth::id()) {
            Flash::error('Vous ne pouvez pas modifier votre propre rôle (risque de perdre l\'accès administrateur).');
        } elseif (!in_array($role, self::$roles, true)) {
            Flash::error('Rôle invalide.');
        } else {
            self::repo()->updateRole($u['id'], $role);
            Flash::success('Le rôle de ' . $u['prenom'] . ' ' . $u['nom'] . ' est maintenant « ' . role_label($role) . ' ».');
        }
        Http::redirect(Http::backToList('users', '/admin/utilisateurs'));
    }

    public static function toggleActif($id)
    {
        Auth::authorize('utilisateurs.manage');
        $u = self::findOr404($id);

        if ((int)$u['id'] === Auth::id()) {
            Flash::error('Vous ne pouvez pas désactiver votre propre compte.');
        } else {
            $new = (int)$u['actif'] === 1 ? 0 : 1;
            self::repo()->setActif($u['id'], $new);
            Flash::success('Le compte de ' . $u['prenom'] . ' ' . $u['nom'] . ($new ? ' est réactivé.' : ' est désactivé.'));
        }
        Http::redirect(Http::backToList('users', '/admin/utilisateurs'));
    }
}
