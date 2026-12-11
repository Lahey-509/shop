<section class="text-center py-5">
  <p class="display-3 fw-bold text-muted mb-0">404</p>
  <h1 class="h3">Page introuvable</h1>
  <p class="text-muted"><?= e($message ?: "L'adresse demandée n'existe pas ou n'existe plus.") ?></p>
  <p>
    <a class="btn btn-primary" href="<?= e(url(Auth::check() ? Auth::homePath() : '/')) ?>">Retour à l'accueil</a>
    <a class="btn btn-outline-secondary" href="#" data-history-back>Page précédente</a>
  </p>
</section>
