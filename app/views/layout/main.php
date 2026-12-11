<?php
// Gabarit commun à toutes les pages. Variables attendues : $content (HTML de la page), $title, $crumbs (facultatif).
$user = current_user();
$crumbs = $crumbs ?? [];
$icones = ['success' => 'Succès', 'danger' => 'Erreur', 'warning' => 'Attention', 'info' => 'Information'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php /* URL de base exposée au JavaScript sans script inline (compatible avec la politique CSP) */ ?>
  <meta name="app-base" content="<?= e(rtrim(Flight::request()->base, '/')) ?>">
  <title><?= e($title ?? 'Shop') ?> – <?= e(config('app_name')) ?></title>
  <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>

<nav class="navbar navbar-expand-lg navbar-dark app-nav">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= e(url(Auth::check() ? Auth::homePath() : '/')) ?>"><?= e(config('app_name')) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
            aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <?php if ($user): ?>
        <ul class="navbar-nav me-auto">
          <?php if (can('dashboard.view')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/tableau-de-bord') ?>" href="<?= e(url('/tableau-de-bord')) ?>">Tableau de bord</a></li>
          <?php endif; ?>
          <?php if (can('commandes.view')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/commandes') ?>" href="<?= e(url('/commandes')) ?>">Commandes</a></li>
          <?php endif; ?>
          <?php if (can('clients.view')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/clients') ?>" href="<?= e(url('/clients')) ?>">Clients</a></li>
          <?php endif; ?>
          <?php if (can('produits.view')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/produits') ?>" href="<?= e(url('/produits')) ?>">Produits</a></li>
          <?php endif; ?>
          <?php if (can('categories.manage')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/categories') ?>" href="<?= e(url('/categories')) ?>">Catégories</a></li>
          <?php endif; ?>
          <?php if (can('utilisateurs.manage')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/admin/utilisateurs') ?>" href="<?= e(url('/admin/utilisateurs')) ?>">Comptes</a></li>
          <?php endif; ?>
          <?php if (can('corbeille.manage')): ?>
            <li class="nav-item"><a class="nav-link<?= nav_attr('/corbeille') ?>" href="<?= e(url('/corbeille')) ?>">Corbeille</a></li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-lg-center flex-column flex-lg-row gap-2">
          <a class="nav-link text-white<?= nav_attr('/profil') ?>" href="<?= e(url('/profil')) ?>">
            <?= e($user['prenom'] . ' ' . $user['nom']) ?> <span class="badge text-bg-light"><?= e(role_label($user['role'])) ?></span>
          </a>
          <form method="post" action="<?= e(url('/deconnexion')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-outline-light btn-sm" type="submit">Se déconnecter</button>
          </form>
        </div>
      <?php else: ?>
        <ul class="navbar-nav ms-auto gap-lg-2">
          <li class="nav-item"><a class="nav-link<?= nav_attr('/connexion') ?>" href="<?= e(url('/connexion')) ?>">Connexion</a></li>
          <li class="nav-item"><a class="btn btn-light btn-sm" href="<?= e(url('/inscription')) ?>">Créer un compte</a></li>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main id="contenu" class="container py-4" tabindex="-1">
  <?php if (!empty($crumbs)): ?>
    <nav aria-label="Fil d'Ariane">
      <ol class="breadcrumb">
        <?php foreach ($crumbs as $i => $c): ?>
          <?php if ($c[1] !== null && $i < count($crumbs) - 1): ?>
            <li class="breadcrumb-item"><a href="<?= e(url($c[1])) ?>"><?= e($c[0]) ?></a></li>
          <?php else: ?>
            <li class="breadcrumb-item active" aria-current="page"><?= e($c[0]) ?></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ol>
    </nav>
  <?php endif; ?>

  <?php /* Messages de retour (succès / erreur) : texte explicite + icône, jamais la couleur seule */ ?>
  <div aria-live="polite">
    <?php foreach (Flash::pull() as $m): ?>
      <div class="alert alert-<?= e($m['type']) ?> alert-dismissible fade show" role="<?= $m['type'] === 'danger' ? 'alert' : 'status' ?>">
        <strong><?= e($icones[$m['type']] ?? 'Information') ?> :</strong> <?= e($m['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer le message"></button>
      </div>
    <?php endforeach; ?>
  </div>

  <?= $content ?>
</main>

<footer class="container py-4 text-muted small">
  <?= e(config('app_name')) ?> – application de gestion (projet ITU, FlightPHP + SQLite)
</footer>

<script src="<?= e(url('/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('/js/app.js')) ?>" defer></script>
<script src="<?= e(url('/js/validation-ajax.js')) ?>" defer></script>
</body>
</html>
