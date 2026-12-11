<section class="text-center py-5">
  <p class="display-3 fw-bold text-muted mb-0">500</p>
  <h1 class="h3">Un problème est survenu</h1>
  <p class="text-muted">Votre demande n'a pas pu aboutir. Réessayez dans un instant ; si le problème continue, prévenez l'administrateur.</p>
  <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">Retour à l'accueil</a></p>
  <?php if (!empty($detail)): /* visible uniquement en mode debug (SHOP_DEBUG=1) */ ?>
    <pre class="text-start small border rounded p-3 bg-light"><?= e($detail) ?></pre>
  <?php endif; ?>
</section>
