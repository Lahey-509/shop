<section class="py-4 text-center">
  <h1 class="display-5 fw-bold">Bienvenue sur Shop</h1>
  <p class="lead text-muted mx-auto hero-text">
    Gérez vos clients, vos produits et vos commandes au même endroit : saisie rapide,
    suivi du stock et chiffres clés pour piloter la boutique.
  </p>
  <p class="d-flex justify-content-center gap-2 flex-wrap">
    <a class="btn btn-primary btn-lg" href="<?= e(url('/connexion')) ?>">Se connecter</a>
    <a class="btn btn-outline-primary btn-lg" href="<?= e(url('/inscription')) ?>">Créer un compte</a>
  </p>
</section>

<section class="row g-3 mt-2">
  <div class="col-md-4"><div class="card h-100"><div class="card-body">
    <h2 class="h5">Commandes</h2>
    <p class="mb-0 text-muted">Enregistrez une commande en quelques clics, le stock se met à jour automatiquement.</p>
  </div></div></div>
  <div class="col-md-4"><div class="card h-100"><div class="card-body">
    <h2 class="h5">Clients et produits</h2>
    <p class="mb-0 text-muted">Recherchez, filtrez et triez vos fiches ; retrouvez l'historique de chaque client.</p>
  </div></div></div>
  <div class="col-md-4"><div class="card h-100"><div class="card-body">
    <h2 class="h5">Tableau de bord</h2>
    <p class="mb-0 text-muted">Chiffre d'affaires, panier moyen et alertes de stock pour les responsables.</p>
  </div></div></div>
</section>
