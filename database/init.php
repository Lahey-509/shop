<?php
/**
 * Création de la base SQLite à partir des scripts SQL.
 *
 * Usage :  php database/init.php            -> schéma + données de démonstration
 *          php database/init.php --vide     -> schéma seulement (base vide)
 *
 * ATTENTION : la base existante (storage/shop.sqlite) est SUPPRIMÉE puis recréée.
 */
if (PHP_SAPI !== 'cli') {
    exit("Ce script se lance en ligne de commande : php database/init.php\n");
}

if (!extension_loaded('pdo_sqlite')) {
    exit("Extension pdo_sqlite absente. Activez-la dans php.ini (extension=pdo_sqlite) puis relancez.\n");
}

$config = require __DIR__ . '/../app/config/config.php';
$dbPath = $config['db_path'];
$avecDonnees = !in_array('--vide', $argv, true);

if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0775, true);
}
if (file_exists($dbPath)) {
    unlink($dbPath);   // on repart d'une base propre
}

$pdo = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

// Exécute un fichier SQL complet (plusieurs instructions séparées par « ; »)
function executer(PDO $pdo, $fichier)
{
    $sql = file_get_contents($fichier);
    if ($sql === false) {
        throw new RuntimeException("Fichier introuvable : $fichier");
    }
    $pdo->exec($sql);
}

executer($pdo, __DIR__ . '/schema.sql');
echo "[ok] Schéma créé\n";

if ($avecDonnees) {
    executer($pdo, __DIR__ . '/seed.sql');
    $nb = $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    echo "[ok] Données de démonstration insérées ($nb clients)\n";
}

echo "[ok] Base prête : $dbPath\n";
