<?php
/**
 * Amorçage de l'application : fuseau horaire, chargement des classes, session,
 * connexion à la base SQLite, filtres de sécurité, gestion des erreurs, routes.
 */

// ---------------------------------------------------------------- 1. Fonctions et classes
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/services/Csrf.php';   // contient aussi la classe FormGuard

date_default_timezone_set(config('timezone', 'UTC'));

// Chargement automatique : NomDeClasse -> app/{controllers,services,repositories}/NomDeClasse.php
spl_autoload_register(function ($class) {
    foreach (['controllers', 'services', 'repositories'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// ---------------------------------------------------------------- 2. Session sécurisée
$base = rtrim(Flight::request()->base, '/');
session_name('shop_session');
session_set_cookie_params([
    'lifetime' => 0,                                  // le cookie disparaît à la fermeture du navigateur
    'path'     => $base === '' ? '/' : $base,
    'httponly' => true,                               // illisible par JavaScript (limite le vol de session via XSS)
    'samesite' => 'Lax',                              // limite l'envoi du cookie depuis d'autres sites (CSRF)
    'secure'   => !empty($_SERVER['HTTPS']),          // en HTTPS, le cookie ne circule jamais en clair
]);
session_start();

// Déconnexion automatique après une période d'inactivité (durée choisie par le binôme)
$idleLimit = (int)config('session_idle_minutes', 120) * 60;
if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $idleLimit) {
    unset($_SESSION['user_id']);
    $_SESSION['_flash'][] = ['type' => 'info', 'message' => 'Votre session a expiré par inactivité. Veuillez vous reconnecter.'];
}
$_SESSION['last_activity'] = time();

// ---------------------------------------------------------------- 3. Base de données (PDO + SQLite)
if (!is_file(config('db_path'))) {
    http_response_code(503);
    exit('<!DOCTYPE html><meta charset="utf-8"><title>Base absente</title><body style="font-family:sans-serif;max-width:40rem;margin:3rem auto">'
        . '<h1>Base de données introuvable</h1><p>Créez-la avec la commande suivante, à la racine du projet :</p>'
        . '<pre>php database/init.php</pre></body>');
}

Flight::register('db', 'PDO', ['sqlite:' . config('db_path')], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');    // SQLite n'applique pas les clés étrangères sans cela
    $pdo->exec('PRAGMA busy_timeout = 3000');  // attend un peu si la base est occupée au lieu d'échouer
});

Flight::set('flight.views.path', __DIR__ . '/views');

// ---------------------------------------------------------------- 4. Filtre exécuté avant chaque requête
Flight::before('start', function () {
    $resp = Flight::response();
    // En-têtes de sécurité
    $resp->header('X-Content-Type-Options', 'nosniff');
    $resp->header('X-Frame-Options', 'DENY');
    $resp->header('Referrer-Policy', 'same-origin');
    $resp->header('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self'; form-action 'self'; frame-ancestors 'none'");
    $resp->header('Cache-Control', 'no-store');   // pas de copie de pages privées dans le cache

    // Toute requête POST doit présenter le jeton CSRF (champ de formulaire ou en-tête pour AJAX)
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Csrf::verify($token)) {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            if (strpos($path, '/api/') !== false) {
                Http::json(['ok' => false, 'errors' => ['_global' => 'Session expirée, rechargez la page.'], 'values' => []], 403);
            }
            Http::forbidden('Votre session a expiré ou le formulaire n\'est pas valide. Rechargez la page et recommencez.');
        }
    }
});

// ---------------------------------------------------------------- 5. Pages d'erreur sans détail technique
Flight::map('notFound', function () {
    Http::render('errors/404', ['title' => 'Page introuvable', 'message' => null], 404);
});

Flight::map('error', function (Throwable $e) {
    // Le détail technique va dans un journal, jamais à l'écran (sauf mode debug)
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents(
        $dir . '/app.log',
        '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n",
        FILE_APPEND
    );
    try {
        Flight::response()->clearBody();
        Http::render('errors/500', [
            'title' => 'Erreur', 'detail' => config('debug') ? $e->getMessage() . "\n" . $e->getTraceAsString() : null,
        ], 500);
    } catch (Throwable $e2) {
        Flight::response()->status(500)->write('<h1>Une erreur est survenue.</h1><p>Veuillez réessayer plus tard.</p>');
    }
});

// ---------------------------------------------------------------- 6. Routes
require_once __DIR__ . '/routes.php';
