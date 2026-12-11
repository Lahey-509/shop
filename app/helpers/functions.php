<?php
// ============================================================================
// Fonctions utilitaires globales, utilisées surtout dans les vues.
// ============================================================================

/** Lit la configuration : config('lockout.max_attempts'). */
function config($key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
    }
    $val = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) {
            return $default;
        }
        $val = $val[$part];
    }
    return $val;
}

/** Échappe une valeur pour l'afficher en HTML (protège contre les failles XSS). */
function e($v)
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Construit une adresse interne en tenant compte du sous-dossier (ex. /shop/public). */
function url($path = '')
{
    $base = rtrim(Flight::request()->base, '/');
    return $base . '/' . ltrim($path, '/');
}

/** Montant en Ariary : 12500 -> « 12 500 Ar » (espace insécable). */
function money($n)
{
    return number_format((int)$n, 0, ',', "\xC2\xA0") . "\xC2\xA0Ar";
}

/** Décalage du fuseau d'affichage par rapport à UTC, en secondes (ex. +10800 à Madagascar). */
function tz_offset()
{
    static $off = null;
    if ($off === null) {
        $tz = new DateTimeZone(config('timezone', 'UTC'));
        $off = $tz->getOffset(new DateTime('now', new DateTimeZone('UTC')));
    }
    return $off;
}

/** Convertit une date UTC de la base en date locale lisible. */
function local_dt($utc, $format = 'd/m/Y H:i')
{
    if (!$utc) {
        return '';
    }
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone(config('timezone', 'UTC')));
    return $d->format($format);
}

// ---------------------------------------------------------------- Utilisateur / droits
function current_user()
{
    return Auth::user();
}

/** Vrai si l'utilisateur connecté possède la permission (pour masquer/afficher des boutons). */
function can($permission)
{
    return Auth::can($permission);
}

// ---------------------------------------------------------------- Formulaires
function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Jeton à usage unique contre le double envoi (voir FormGuard). */
function form_guard_field($name)
{
    return '<input type="hidden" name="_once" value="' . e(FormGuard::issue($name)) . '">';
}

/** Classe CSS Bootstrap selon la présence d'une erreur sur le champ. */
function invalid_class($errors, $field)
{
    return !empty($errors[$field]) ? ' is-invalid' : '';
}

/** Lit un champ POST/GET (chaîne) sans warning. */
function input($key, $default = '', $source = null)
{
    $src = $source ?? $_POST;
    $v = $src[$key] ?? $default;
    return is_string($v) ? $v : $default;
}

// ---------------------------------------------------------------- Listes : tri, pagination
/** Adresse courante avec certains paramètres de requête modifiés (null = retirer). */
function query_with(array $changes)
{
    $q = $_GET;
    foreach ($changes as $k => $v) {
        if ($v === null || $v === '') {
            unset($q[$k]);
        } else {
            $q[$k] = $v;
        }
    }
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    return $path . (empty($q) ? '' : '?' . http_build_query($q));
}

/** En-tête de colonne triable (lien + indicateur ▲/▼ + aria-sort pour les lecteurs d'écran). */
function sort_th($label, $col, $sort, $dir, $class = '')
{
    $actif = ($sort === $col);
    $nextDir = ($actif && $dir === 'asc') ? 'desc' : 'asc';
    $href = query_with(['sort' => $col, 'dir' => $nextDir, 'page' => null]);
    $arrow = $actif ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $aria = $actif ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none';
    return '<th scope="col" class="' . e($class) . '" aria-sort="' . $aria . '"><a class="sort-link" href="'
        . e($href) . '">' . e($label) . $arrow . '</a></th>';
}

/** Libellé + classe d'un statut de commande (le texte porte le sens, pas seulement la couleur). */
function statut_badge($statut)
{
    $map = [
        'draft'     => ['Brouillon', 'text-bg-secondary'],
        'validated' => ['Validée', 'text-bg-info'],
        'delivered' => ['Livrée', 'text-bg-success'],
        'cancelled' => ['Annulée', 'text-bg-dark'],
    ];
    $m = $map[$statut] ?? [$statut, 'text-bg-light'];
    return '<span class="badge ' . $m[1] . '">' . e($m[0]) . '</span>';
}

function statut_label($statut)
{
    $labels = ['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'];
    return $labels[$statut] ?? $statut;
}

function role_label($role)
{
    $labels = ['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur'];
    return $labels[$role] ?? $role;
}

/**
 * Courbe d'évolution en SVG pur (aucune bibliothèque JS) : chiffre d'affaires par jour, en Ariary.
 * Une courbe convient à une grandeur qui évolue dans le temps. $labels : dates 'Y-m-d' ; $values : montants.
 * Un tableau de valeurs équivalent est ajouté par la vue (accessibilité).
 */
function svg_line_chart(array $labels, array $values)
{
    $n = count($values);
    $w = 720; $h = 240; $padL = 64; $padR = 14; $padT = 16; $padB = 34;
    $max = max($values ? max($values) : 0, 1);
    $pow = pow(10, floor(log10($max)));
    $niceMax = ceil($max / $pow) * $pow;          // échelle « ronde » pour l'axe vertical
    $innerW = $w - $padL - $padR;
    $innerH = $h - $padT - $padB;
    $stepX = $n > 1 ? $innerW / ($n - 1) : 0;

    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="chart" role="img" aria-labelledby="chartTitle chartDesc">';
    $svg .= '<title id="chartTitle">Chiffre d\'affaires par jour</title>';
    $svg .= '<desc id="chartDesc">Courbe du chiffre d\'affaires quotidien en Ariary (commandes validées et livrées).</desc>';
    for ($i = 0; $i <= 4; $i++) {
        $y = $padT + $innerH - ($innerH * $i / 4);
        $svg .= '<line x1="' . $padL . '" y1="' . $y . '" x2="' . ($w - $padR) . '" y2="' . $y . '" class="chart-grid"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . ($y + 4) . '" text-anchor="end" class="chart-axis">'
            . e(number_format($niceMax * $i / 4, 0, ',', ' ')) . '</text>';
    }
    $pts = [];
    foreach ($values as $i => $v) {
        $x = $padL + ($n > 1 ? $i * $stepX : $innerW / 2);
        $y = $padT + $innerH - $innerH * ($v / $niceMax);
        $pts[] = [round($x, 2), round($y, 2)];
    }
    if ($n > 1) {
        $line = implode(' ', array_map(function ($p) { return $p[0] . ',' . $p[1]; }, $pts));
        $baseY = $padT + $innerH;
        $svg .= '<polygon class="chart-area" points="' . $padL . ',' . $baseY . ' ' . $line . ' ' . end($pts)[0] . ',' . $baseY . '"/>';
        $svg .= '<polyline class="chart-line" points="' . $line . '"/>';
    }
    $every = max(1, (int)ceil($n / 8));            // une étiquette de date sur N pour rester lisible
    foreach ($pts as $i => $p) {
        $date = local_label($labels[$i]);
        $svg .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="3.5" class="chart-dot"><title>'
            . e($date . ' : ' . money($values[$i])) . '</title></circle>';
        if ($i % $every === 0) {
            $svg .= '<text x="' . $p[0] . '" y="' . ($h - 12) . '" text-anchor="middle" class="chart-axis">' . e($date) . '</text>';
        }
    }
    return $svg . '</svg>';
}

/** 'Y-m-d' -> 'd/m' */
function local_label($ymd)
{
    $p = explode('-', $ymd);
    return count($p) === 3 ? $p[2] . '/' . $p[1] : $ymd;
}

// ---------------------------------------------------------------- Navigation
/** Chemin demandé, sans le sous-dossier du projet (ex. /clients/12). */
function current_path()
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(Flight::request()->base, '/');
    if ($base !== '' && strpos($path, $base) === 0) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return $path;
}

/** Classe « active » + aria-current pour l'entrée de menu dont l'adresse commence par $prefix. */
function nav_attr($prefix)
{
    $p = current_path();
    $actif = ($p === $prefix || strpos($p, rtrim($prefix, '/') . '/') === 0);
    return $actif ? ' active" aria-current="page' : '';
}
