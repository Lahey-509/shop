<h1 class="h3 mb-3">Mon profil</h1>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body p-4">
      <h2 class="h5">Informations personnelles</h2>
      <form method="post" action="<?= e(url('/profil')) ?>" data-validate="profile" data-loading novalidate>
        <?= csrf_field() ?>
        <div id="formStatus" class="alert d-none" role="alert"></div>
        <div class="row g-3">
          <div class="col-sm-6">
            <label for="nom" class="form-label">Nom</label>
            <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" aria-required="true">
            <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
          </div>
          <div class="col-sm-6">
            <label for="prenom" class="form-label">Prénom</label>
            <input id="prenom" name="prenom" class="form-control<?= invalid_class($errors, 'prenom') ?>" value="<?= e($values['prenom']) ?>" aria-required="true">
            <div class="invalid-feedback" data-error-for="prenom"><?= e($errors['prenom'] ?? '') ?></div>
          </div>
          <div class="col-12">
            <label for="email" class="form-label">E-mail</label>
            <input id="email" name="email" type="email" class="form-control<?= invalid_class($errors, 'email') ?>" value="<?= e($values['email']) ?>" aria-required="true">
            <div class="invalid-feedback" data-error-for="email"><?= e($errors['email'] ?? '') ?></div>
          </div>
          <div class="col-12">
            <label for="telephone" class="form-label">Téléphone</label>
            <input id="telephone" name="telephone" inputmode="tel" class="form-control<?= invalid_class($errors, 'telephone') ?>" value="<?= e($values['telephone']) ?>" aria-required="true">
            <div class="invalid-feedback" data-error-for="telephone"><?= e($errors['telephone'] ?? '') ?></div>
          </div>
          <div class="col-12">
            <label for="current_password_profile" class="form-label">Mot de passe actuel <span class="text-muted fw-normal">(seulement si vous changez d'e-mail)</span></label>
            <input id="current_password_profile" name="current_password_profile" type="password" autocomplete="current-password" class="form-control<?= invalid_class($errors, 'current_password_profile') ?>">
            <div class="invalid-feedback"><?= e($errors['current_password_profile'] ?? '') ?></div>
          </div>
          <div class="col-12">
            <span class="form-label d-block">Rôle</span>
            <span class="badge text-bg-secondary"><?= e(role_label($user['role'])) ?></span>
            <span class="form-text d-block">Le rôle est géré par un administrateur ; il ne peut pas être modifié ici.</span>
          </div>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Enregistrer le profil</button>
      </form>
    </div></div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body p-4">
      <h2 class="h5">Changer le mot de passe</h2>
      <form method="post" action="<?= e(url('/profil/mot-de-passe')) ?>" data-validate="password" data-loading novalidate>
        <?= csrf_field() ?>
        <div id="formStatusPwd" class="alert d-none" role="alert"></div>
        <div class="mb-3">
          <label for="current_password" class="form-label">Mot de passe actuel</label>
          <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="form-control<?= invalid_class($pwdErrors, 'current_password') ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="current_password"><?= e($pwdErrors['current_password'] ?? '') ?></div>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Nouveau mot de passe</label>
          <input id="password" name="password" type="password" autocomplete="new-password" class="form-control<?= invalid_class($pwdErrors, 'password') ?>" aria-describedby="pwdHelp" aria-required="true">
          <div class="form-text" id="pwdHelp">8 caractères minimum.</div>
          <div class="invalid-feedback" data-error-for="password"><?= e($pwdErrors['password'] ?? '') ?></div>
        </div>
        <div class="mb-3">
          <label for="confirm_password" class="form-label">Confirmation</label>
          <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" class="form-control<?= invalid_class($pwdErrors, 'confirm_password') ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="confirm_password"><?= e($pwdErrors['confirm_password'] ?? '') ?></div>
        </div>
        <button class="btn btn-primary" type="submit">Modifier le mot de passe</button>
      </form>
    </div></div>
  </div>
</div>
