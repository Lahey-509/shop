<?php
/**
 * Authentification (qui es-tu ?) et autorisation (as-tu le droit ?).
 *
 * - L'identité est conservée dans la SESSION PHP : seul l'identifiant utilisateur y est stocké.
 *   À chaque requête, l'utilisateur est RELU en base : un compte désactivé ou un rôle modifié
 *   par l'administrateur prend effet immédiatement.
 * - Le rôle ne vient JAMAIS du navigateur : toujours de la base de données.
 * - Les droits sont définis dans app/config/permissions.php.
 */
class Auth
{
    private static $user = false;   // false = pas encore chargé, null = visiteur

    /** Utilisateur connecté (tableau) ou null pour un visiteur. */
    public static function user()
    {
        if (self::$user === false) {
            self::$user = null;
            $id = $_SESSION['user_id'] ?? null;
            if ($id) {
                $u = (new UserRepository(Flight::db()))->find((int)$id);
                if ($u && (int)$u['actif'] === 1) {
                    self::$user = $u;
                } else {
                    unset($_SESSION['user_id']);   // compte supprimé ou désactivé
                }
            }
        }
        return self::$user;
    }

    public static function check()
    {
        return self::user() !== null;
    }

    public static function id()
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function role()
    {
        $u = self::user();
        return $u ? $u['role'] : 'visiteur';
    }

    /** Ouvre la session de l'utilisateur après une connexion réussie. */
    public static function login(array $user)
    {
        // Nouvel identifiant de session : empêche la « fixation de session »
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        self::$user = false;   // forcera un rechargement
    }

    /** Détruit complètement la session. */
    public static function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
    }

    /** Le rôle courant possède-t-il cette permission ? */
    public static function can($permission)
    {
        static $perms = null;
        if ($perms === null) {
            $perms = require __DIR__ . '/../config/permissions.php';
        }
        if (!self::check() || !isset($perms[$permission])) {
            return false;   // permission inconnue => refusé par défaut
        }
        return in_array(self::role(), $perms[$permission], true);
    }

    /** Exige d'être connecté : sinon redirection vers la connexion (on retient la page demandée). */
    public static function requireLogin()
    {
        if (!self::check()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '';
            }
            Flash::info('Veuillez vous connecter pour accéder à cette page.');
            Http::redirect('/connexion');
        }
    }

    /**
     * Point de contrôle appelé en tête de CHAQUE action de contrôleur :
     * non connecté -> page de connexion ; connecté sans le droit -> 403.
     */
    public static function authorize($permission)
    {
        self::requireLogin();
        if (!self::can($permission)) {
            Http::forbidden();
        }
    }

    /** Peut-il voir cette commande ? Responsable : toutes ; Utilisateur : seulement les siennes. */
    public static function canSeeOrder(array $order)
    {
        if (self::can('commandes.view_all')) {
            return true;
        }
        return self::can('commandes.view') && (int)$order['user_id'] === self::id();
    }

    /** Peut-il modifier cette commande ? Utilisateur : la sienne, tant qu'elle est « en attente ». */
    public static function canEditOrder(array $order)
    {
        if (!self::can('commandes.edit') || !self::canSeeOrder($order)) {
            return false;
        }
        if (self::can('commandes.view_all')) {
            return true;
        }
        return $order['statut'] === 'draft';
    }

    /** Adresse de la page d'accueil selon le rôle. */
    public static function homePath()
    {
        if (self::can('dashboard.view')) {
            return '/tableau-de-bord';
        }
        return self::check() ? '/commandes' : '/';
    }

    /** Chemin « page demandée avant la connexion », validé (adresse interne uniquement). */
    public static function pullIntended($default)
    {
        $uri = $_SESSION['intended'] ?? '';
        unset($_SESSION['intended']);
        if ($uri !== '' && $uri[0] === '/' && strpos($uri, '//') !== 0) {
            // On retire le sous-dossier : Http::redirect() le rajoute
            $base = rtrim(Flight::request()->base, '/');
            if ($base !== '' && strpos($uri, $base) === 0) {
                $uri = substr($uri, strlen($base)) ?: '/';
            }
            return $uri;
        }
        return $default;
    }
}
