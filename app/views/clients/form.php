<?php
// Formulaire client (création et modification). $customer = null en création.
$edition = $customer !== null;
$action = $edition ? url('/clients/' . $customer['id'] . '/modifier') : url('/clients/nouveau');
?>
<h1 class="h3 mb-3"><?= $edition ? 'Modifier le client' : 'Nouveau client' ?></h1>

<div class="card" style="max-width: 44rem;">
  <div class="card-body p-4">
    <form method="post" action="<?= e($action) ?>" data-validate="customer" data-loading novalidate>
      <?= csrf_field() ?>
      <?php if ($edition): ?>
        <input type="hidden" name="_id" value="<?= (int)$customer['id'] ?>">
      <?php else: ?>
        <?= form_guard_field('customer_new') ?>
      <?php endif; ?>
      <div id="formStatus" class="alert d-none" role="alert"></div>

      <div class="row g-3">
        <div class="col-sm-6">
          <label for="nom" class="form-label">Nom <span class="text-danger" aria-hidden="true">*</span></label>
          <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
        </div>
        <div class="col-sm-6">
          <label for="prenom" class="form-label">Prénom</label>
          <input id="prenom" name="prenom" class="form-control<?= invalid_class($errors, 'prenom') ?>" value="<?= e($values['prenom']) ?>">
          <div class="invalid-feedback" data-error-for="prenom"><?= e($errors['prenom'] ?? '') ?></div>
        </div>
        <div class="col-sm-6">
          <label for="telephone" class="form-label">Téléphone <span class="text-danger" aria-hidden="true">*</span></label>
          <input id="telephone" name="telephone" inputmode="tel" class="form-control<?= invalid_class($errors, 'telephone') ?>" value="<?= e($values['telephone']) ?>" aria-required="true" aria-describedby="telHelp">
          <div class="form-text" id="telHelp">Chiffres uniquement, 8 à 15 (ex. 0341234567).</div>
          <div class="invalid-feedback" data-error-for="telephone"><?= e($errors['telephone'] ?? '') ?></div>
        </div>
        <div class="col-sm-6">
          <label for="email" class="form-label">E-mail</label>
          <input id="email" name="email" type="email" class="form-control<?= invalid_class($errors, 'email') ?>" value="<?= e($values['email']) ?>">
          <div class="invalid-feedback" data-error-for="email"><?= e($errors['email'] ?? '') ?></div>
        </div>
        <div class="col-12">
          <label for="adresse" class="form-label">Adresse</label>
          <input id="adresse" name="adresse" class="form-control<?= invalid_class($errors, 'adresse') ?>" value="<?= e($values['adresse']) ?>">
          <div class="invalid-feedback" data-error-for="adresse"><?= e($errors['adresse'] ?? '') ?></div>
        </div>
      </div>

      <p class="text-muted small mt-3 mb-0"><span class="text-danger" aria-hidden="true">*</span> Champ obligatoire</p>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit"><?= $edition ? 'Enregistrer' : 'Créer le client' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url($edition ? '/clients/' . $customer['id'] : '/clients')) ?>">Annuler</a>
      </div>
    </form>
  </div>
</div>
