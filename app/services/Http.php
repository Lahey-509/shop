<?php
/**
 * Petites aides HTTP communes aux contrôleurs : rendu de page avec le gabarit,
 * redirection, pages d'erreur 403 / 404, accès aux paramètres de liste.
 */
class Http
{
    /**
     * Affiche une vue dans le gabarit commun (layout/main).
     * Le HTML est construit en chaîne puis confié à Flight avec le bon code HTTP.
     */
    public static function render($template, array $data = [], $status = 200)
    {
        $view = Flight::view();
        $content = $view->fetch($template, $data);
        $html = $view->fetch('layout/main', array_merge($data, ['content' => $content]));

        $resp = Flight::response();
        $resp->status($status);
        $resp->write($html);
    }

    /** Redirige vers une adresse interne puis arrête le script (Flight ne s'arrête pas seul). */
    public static function redirect($path)
    {
        // Flight ajoute lui-même le sous-dossier (base) : on le retire s'il est déjà présent
        $base = rtrim(Flight::request()->base, '/');
        if ($base !== '' && strpos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }
        Flight::redirect($path);
        exit;
    }

    public static function notFound($message = null)
    {
        self::render('errors/404', [
            'title'   => 'Page introuvable',
            'message' => $message,
        ], 404);
        Flight::response()->send();
        exit;
    }

    public static function forbidden($message = null)
    {
        self::render('errors/403', [
            'title'   => 'Accès refusé',
            'message' => $message,
        ], 403);
        Flight::response()->send();
        exit;
    }

    /** Réponse JSON (utilisée par la validation AJAX). */
    public static function json($data, $status = 200)
    {
        Flight::json($data, $status);
        Flight::response()->send();
        exit;
    }

    /**
     * Lit les paramètres communs d'une liste : tri (liste blanche), sens, page.
     * Évite d'injecter dans le SQL une colonne fournie par l'URL.
     */
    public static function listParams(array $allowedSorts, $defaultSort, $defaultDir = 'asc')
    {
        $sort = input('sort', $defaultSort, $_GET);
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = $defaultSort;
        }
        $dir = strtolower(input('dir', $defaultDir, $_GET)) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int)input('page', 1, $_GET));
        return [$sort, $dir, $page];
    }

    /** Mémorise l'adresse de la dernière liste (avec filtres) pour « Retour à la liste ». */
    public static function rememberList($key)
    {
        $_SESSION['_lists'][$key] = $_SERVER['REQUEST_URI'] ?? '';
    }

    /** Adresse de la dernière liste consultée, ou une adresse par défaut. */
    public static function backToList($key, $default)
    {
        $uri = $_SESSION['_lists'][$key] ?? '';
        // On n'accepte qu'une adresse interne (évite toute redirection vers un autre site)
        if ($uri !== '' && $uri[0] === '/' && strpos($uri, '//') !== 0) {
            return $uri;
        }
        return url($default);
    }
}
