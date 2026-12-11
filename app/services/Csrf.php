<?php
/**
 * Protection CSRF : un jeton secret par session, placé dans chaque formulaire POST
 * (champ caché `_csrf`) et vérifié côté serveur avant toute route POST.
 * Sans lui, un site malveillant pourrait faire poster un formulaire à la place de
 * l'utilisateur connecté (ex. supprimer un client).
 */
class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Compare en temps constant le jeton reçu à celui de la session. */
    public static function verify($received)
    {
        $expected = $_SESSION['_csrf'] ?? '';
        return is_string($received) && $expected !== '' && hash_equals($expected, $received);
    }
}

/**
 * Anti double-envoi : chaque formulaire de création reçoit un jeton à usage unique.
 * Il n'est « consommé » qu'au moment où l'enregistrement réussit : un second clic ou un
 * rechargement de la page POST est alors refusé au lieu de créer un doublon.
 */
class FormGuard
{
    public static function issue($name)
    {
        // On réutilise le même jeton tant que le formulaire n'a pas été validé avec succès
        if (empty($_SESSION['_once'][$name])) {
            $_SESSION['_once'][$name] = bin2hex(random_bytes(16));
        }
        return $_SESSION['_once'][$name];
    }

    /** Retourne true si le jeton est valide (et le consomme), false si déjà utilisé / absent. */
    public static function consume($name, $received)
    {
        $expected = $_SESSION['_once'][$name] ?? '';
        if ($expected === '' || !is_string($received) || !hash_equals($expected, $received)) {
            return false;
        }
        unset($_SESSION['_once'][$name]);
        return true;
    }

    /** Vérifie sans consommer (pour contrôler avant de valider). */
    public static function peek($name, $received)
    {
        $expected = $_SESSION['_once'][$name] ?? '';
        return $expected !== '' && is_string($received) && hash_equals($expected, $received);
    }
}
