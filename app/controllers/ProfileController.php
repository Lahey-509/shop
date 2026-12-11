<?php
/**
 * Profil de l'utilisateur connecté : nom, prénom, e-mail, téléphone et mot de passe.
 * - Le RÔLE n'est jamais lu dans la requête : seul un administrateur le modifie (page Comptes).
 * - Changer d'e-mail OU de mot de passe exige le mot de passe actuel (sinon une session volée
 *   permettrait de prendre définitivement le contrôle du compte).
 */
class ProfileController
{
    private static function page(array $user, array $pv, array $pe, array $we, $status = 200)
    {
        Http::render('profile/index', [
            'title' => 'Mon profil', 'user' => $user, 'values' => $pv, 'errors' => $pe, 'pwdErrors' => $we,
            'crumbs' => [['Mon profil', null]],
        ], $status);
    }

    private static function values(array $u)
    {
        return ['nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'telephone' => $u['telephone']];
    }

    public static function show()
    {
        Auth::authorize('profil.edit');
        self::page(Auth::user(), self::values(Auth::user()), [], []);
    }

    public static function update()
    {
        Auth::authorize('profil.edit');
        $u = Auth::user();
        $res = Validator::validateProfile($_POST, ['id' => $u['id']]);
        $errors = $res['errors'];

        // Vérification supplémentaire : changer l'e-mail demande le mot de passe actuel
        $emailChange = $res['values']['email'] !== strtolower($u['email']);
        if ($emailChange && !isset($errors['email']) && !password_verify(input('current_password_profile'), $u['password_hash'])) {
            $errors['current_password_profile'] = 'Saisissez votre mot de passe actuel pour changer d\'e-mail.';
        }
        if (!empty($errors)) {
            self::page($u, $res['values'], $errors, [], 422);
            return;
        }

        // Le rôle n'est pas transmis : même si « role » est présent dans la requête, il est ignoré
        (new UserRepository(Flight::db()))->updateProfile(
            $u['id'], $res['values']['nom'], $res['values']['prenom'], $res['values']['email'], $res['values']['telephone']
        );
        Flash::success('Votre profil a été mis à jour.');
        Http::redirect('/profil');
    }

    public static function updatePassword()
    {
        Auth::authorize('profil.edit');
        $u = Auth::user();
        $pv = self::values($u);

        $res = Validator::validatePassword($_POST);
        if (!$res['ok']) {
            self::page($u, $pv, [], $res['errors'], 422);
            return;
        }

        $pdo = Flight::db();
        $svc = new UserService(new UserRepository($pdo), new LoginAttemptRepository($pdo));
        if (!$svc->changePassword($u, input('current_password'), input('password'))) {
            self::page($u, $pv, [], ['current_password' => 'Le mot de passe actuel est incorrect.'], 422);
            return;
        }

        // Après un changement de mot de passe, on renouvelle l'identifiant de session par précaution
        session_regenerate_id(true);
        Flash::success('Votre mot de passe a été modifié.');
        Http::redirect('/profil');
    }
}
