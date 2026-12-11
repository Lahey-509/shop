<h1 class="h3 mb-3">Renommer la catégorie</h1>
<div class="card" style="max-width: 32rem;">
  <div class="card-body p-4">
    <form method="post" action="<?= e(url('/categories/' . $category['id'] . '/modifier')) ?>" data-validate="category" data-loading novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="_id" value="<?= (int)$category['id'] ?>">
      <div id="formStatus" class="alert d-none" role="alert"></div>
      <div class="mb-3">
        <label for="nom" class="form-label">Nom</label>
        <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" aria-required="true">
        <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Enregistrer</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/categories')) ?>">Annuler</a>
      </div>
    </form>
  </div>
</div>
