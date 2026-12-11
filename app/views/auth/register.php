<?php
// Formulaire d'inscription (repris du squelette : validation AJAX + soumission finale revalidée par le serveur)
?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">Créer un compte</h1>
        <p class="text-muted">Les nouveaux comptes ont le rôle « Utilisateur ». Un administrateur peut ensuite modifier le rôle.</p>

        <form method="post" action="<?= e(url('/inscription')) ?>" data-validate="register" data-loading novalidate>
          <?= csrf_field() ?>
          <?= form_guard_field('register') ?>
          <div id="formStatus" class="alert d-none" role="alert"></div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="nom" class="form-label">Nom</label>
              <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" autocomplete="family-name" aria-required="true">
              <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
            </div>
            <div class="col-sm-6">
              <label for="prenom" class="form-label">Prénom</label>
              <input id="prenom" name="prenom" class="form-control<?= invalid_class($errors, 'prenom') ?>" value="<?= e($values['prenom']) ?>" autocomplete="given-name" aria-required="true">
              <div class="invalid-feedback" data-error-for="prenom"><?= e($errors['prenom'] ?? '') ?></div>
            </div>
            <div class="col-12">
              <label for="email" class="form-label">E-mail</label>
              <input id="email" name="email" type="email" class="form-control<?= invalid_class($errors, 'email') ?>" value="<?= e($values['email']) ?>" autocomplete="email" aria-required="true">
              <div class="invalid-feedback" data-error-for="email"><?= e($errors['email'] ?? '') ?></div>
            </div>
            <div class="col-12">
              <label for="telephone" class="form-label">Téléphone</label>
              <input id="telephone" name="telephone" inputmode="tel" class="form-control<?= invalid_class($errors, 'telephone') ?>" value="<?= e($values['telephone']) ?>" autocomplete="tel" aria-describedby="telHelp" aria-required="true">
              <div class="form-text" id="telHelp">Chiffres uniquement, 8 à 15 (ex. 0341234567).</div>
              <div class="invalid-feedback" data-error-for="telephone"><?= e($errors['telephone'] ?? '') ?></div>
            </div>
            <div class="col-sm-6">
              <label for="password" class="form-label">Mot de passe</label>
              <input id="password" name="password" type="password" class="form-control<?= invalid_class($errors, 'password') ?>" autocomplete="new-password" aria-describedby="pwdHelp" aria-required="true">
              <div class="form-text" id="pwdHelp">8 caractères minimum.</div>
              <div class="invalid-feedback" data-error-for="password"><?= e($errors['password'] ?? '') ?></div>
            </div>
            <div class="col-sm-6">
              <label for="confirm_password" class="form-label">Confirmation</label>
              <input id="confirm_password" name="confirm_password" type="password" class="form-control<?= invalid_class($errors, 'confirm_password') ?>" autocomplete="new-password" aria-required="true">
              <div class="invalid-feedback" data-error-for="confirm_password"><?= e($errors['confirm_password'] ?? '') ?></div>
            </div>
          </div>

          <button class="btn btn-primary w-100 mt-4" type="submit">Créer mon compte</button>
        </form>

        <p class="mt-3 mb-0 text-center">Déjà un compte ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
      </div>
    </div>
  </div>
</div>
