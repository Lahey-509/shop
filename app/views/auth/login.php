<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 mb-3">Connexion</h1>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger" role="alert"><strong>Erreur :</strong> <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/connexion')) ?>" data-loading novalidate>
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input id="email" name="email" type="email" class="form-control" autocomplete="username"
                   value="<?= e($values['email']) ?>" required autofocus>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Mot de passe</label>
            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
          </div>
          <button class="btn btn-primary w-100" type="submit">Se connecter</button>
        </form>

        <p class="mt-3 mb-0 text-center">Pas encore de compte ? <a href="<?= e(url('/inscription')) ?>">Créer un compte</a></p>
      </div>
    </div>
  </div>
</div>
