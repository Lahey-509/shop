<?php
/**
 * Inscription, connexion, déconnexion et page d'accueil publique.
 */
class AuthController
{
    private static function service()
    {
        $pdo = Flight::db();
        return new UserService(new UserRepository($pdo), new LoginAttemptRepository($pdo));
    }

    /** Page d'accueil : le visiteur voit une présentation, un connecté est envoyé vers son écran. */
    public static function home()
    {
        if (Auth::check()) {
            Http::redirect(Auth::homePath());
        }
        Http::render('auth/home', ['title' => 'Bienvenue']);
    }

    // ------------------------------------------------------------ Connexion
    public static function showLogin()
    {
        if (Auth::check()) {
            Http::redirect(Auth::homePath());
        }
        Http::render('auth/login', ['title' => 'Connexion', 'values' => ['email' => ''], 'error' => '']);
    }

    public static function login()
    {
        $email = input('email');
        $res = self::service()->attempt($email, input('password'), Flight::request()->ip);

        if (!$res[0]) {
            // On garde l'e-mail saisi mais jamais le mot de passe
            Http::render('auth/login', [
                'title' => 'Connexion', 'values' => ['email' => $email], 'error' => $res[2],
            ], 401);
            return;
        }

        Auth::login($res[1]);
        Flash::success('Bienvenue ' . $res[1]['prenom'] . ' !');
        Http::redirect(Auth::pullIntended(Auth::homePath()));
    }

    // ------------------------------------------------------------ Inscription
    public static function showRegister()
    {
        if (Auth::check()) {
            Http::redirect(Auth::homePath());
        }
        Http::render('auth/register', [
            'title' => 'Inscription',
            'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''],
            'errors' => [],
        ]);
    }

    public static function register()
    {
        if (Auth::check()) {
            Http::redirect(Auth::homePath());
        }
        // Double envoi : si le formulaire a déjà été validé, on ne recrée pas le compte
        if (!FormGuard::peek('register', input('_once'))) {
            Flash::info('Ce formulaire a déjà été envoyé. Vous pouvez vous connecter.');
            Http::redirect('/connexion');
        }

        $res = Validator::validateRegister($_POST);
        if (!$res['ok']) {
            Http::render('auth/register', [
                'title' => 'Inscription', 'values' => $res['values'], 'errors' => $res['errors'],
            ], 422);
            return;
        }

        self::service()->register($res['values'], input('password'));
        FormGuard::consume('register', input('_once'));
        Flash::success('Compte créé. Vous pouvez maintenant vous connecter.');
        Http::redirect('/connexion');
    }

    // ------------------------------------------------------------ Déconnexion
    public static function logout()
    {
        Auth::logout();
        // La session vient d'être détruite : on repart d'une session neuve pour afficher le message
        session_start();
        Flash::success('Vous êtes déconnecté.');
        Http::redirect('/connexion');
    }
}
