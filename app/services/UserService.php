<?php
/**
 * Logique métier des comptes : inscription, connexion, changement de mot de passe.
 */
class UserService
{
    private $repo;
    private $attempts;

    public function __construct(UserRepository $repo, LoginAttemptRepository $attempts)
    {
        $this->repo = $repo;
        $this->attempts = $attempts;
    }

    /**
     * Crée un compte. Le rôle est TOUJOURS « utilisateur » : il n'est jamais lu dans le formulaire.
     * Seul un administrateur peut ensuite promouvoir le compte.
     * Le mot de passe est haché avec password_hash (bcrypt, sel aléatoire intégré).
     */
    public function register(array $values, $plainPassword)
    {
        $hash = password_hash((string)$plainPassword, PASSWORD_DEFAULT);
        return $this->repo->create(
            $values['nom'], $values['prenom'], $values['email'], $values['telephone'], $hash, 'utilisateur'
        );
    }

    /**
     * Tente une connexion.
     * @return array [bool succès, ?array utilisateur, ?string message d'erreur]
     * Le message est volontairement GÉNÉRIQUE : on ne révèle pas si l'e-mail existe.
     */
    public function attempt($email, $password, $ip)
    {
        $email = strtolower(trim((string)$email));

        if ($this->attempts->isLocked($email, $ip)) {
            return [false, null, 'Trop de tentatives échouées. Réessayez dans ' . (int)config('lockout.window_minutes', 15) . ' minutes.'];
        }

        $user = $email !== '' ? $this->repo->findByEmail($email) : null;

        // Même sans compte trouvé, on exécute un password_verify : le temps de réponse ne trahit pas l'existence du compte
        static $faux = null;
        if ($faux === null) {
            $faux = password_hash('mot-de-passe-factice', PASSWORD_DEFAULT);
        }
        $hash = $user ? $user['password_hash'] : $faux;
        $ok = password_verify((string)$password, $hash);

        if (!$user || !$ok || (int)$user['actif'] !== 1) {
            $this->attempts->recordFailure($email, $ip);
            return [false, null, 'E-mail ou mot de passe incorrect.'];
        }

        $this->attempts->clear($email);
        // Met à jour le hash si l'algorithme par défaut de PHP a évolué
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->repo->updatePassword($user['id'], password_hash((string)$password, PASSWORD_DEFAULT));
        }
        return [true, $user, null];
    }

    /** Vérifie l'ancien mot de passe puis enregistre le nouveau. Retourne false si l'ancien est faux. */
    public function changePassword(array $user, $current, $new)
    {
        if (!password_verify((string)$current, $user['password_hash'])) {
            return false;
        }
        $this->repo->updatePassword($user['id'], password_hash((string)$new, PASSWORD_DEFAULT));
        return true;
    }
}
