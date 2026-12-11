<section class="text-center py-5">
  <p class="display-3 fw-bold text-muted mb-0">403</p>
  <h1 class="h3">Accès refusé</h1>
  <p class="text-muted"><?= e($message ?: "Votre rôle ne vous permet pas d'effectuer cette action.") ?></p>
  <p>
    <a class="btn btn-primary" href="<?= e(url(Auth::check() ? Auth::homePath() : '/')) ?>">Retour à l'accueil</a>
  </p>
</section>
