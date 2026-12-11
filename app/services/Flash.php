<?php
/**
 * Messages « flash » : un message de succès / d'erreur stocké en session,
 * affiché une seule fois à la page suivante (pattern POST -> redirection -> GET).
 */
class Flash
{
    public static function add($type, $message)
    {
        // $type : success | danger | warning | info
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function success($m) { self::add('success', $m); }
    public static function error($m)   { self::add('danger', $m); }
    public static function info($m)    { self::add('info', $m); }

    /** Récupère et vide les messages en attente. */
    public static function pull()
    {
        $msgs = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $msgs;
    }
}
