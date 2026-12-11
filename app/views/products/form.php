<?php
$edition = $product !== null;
$action = $edition ? url('/produits/' . $product['id'] . '/modifier') : url('/produits/nouveau');
?>
<h1 class="h3 mb-3"><?= $edition ? 'Modifier le produit' : 'Nouveau produit' ?></h1>

<div class="card" style="max-width: 44rem;">
  <div class="card-body p-4">
    <?php if (empty($categories)): ?>
      <div class="alert alert-warning mb-0">Aucune catégorie n'existe. <a href="<?= e(url('/categories')) ?>">Créez d'abord une catégorie</a>.</div>
    <?php else: ?>
    <form method="post" action="<?= e($action) ?>" data-validate="product" data-loading novalidate>
      <?= csrf_field() ?>
      <?php if (!$edition): ?><?= form_guard_field('product_new') ?><?php endif; ?>
      <div id="formStatus" class="alert d-none" role="alert"></div>

      <div class="row g-3">
        <div class="col-12">
          <label for="nom" class="form-label">Nom du produit <span class="text-danger" aria-hidden="true">*</span></label>
          <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
        </div>
        <div class="col-sm-6">
          <label for="category_id" class="form-label">Catégorie <span class="text-danger" aria-hidden="true">*</span></label>
          <select id="category_id" name="category_id" class="form-select<?= invalid_class($errors, 'category_id') ?>" aria-required="true">
            <option value="">— Choisir —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>"<?= (string)$c['id'] === (string)$values['category_id'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback" data-error-for="category_id"><?= e($errors['category_id'] ?? '') ?></div>
        </div>
        <div class="col-sm-3">
          <label for="prix" class="form-label">Prix (Ar) <span class="text-danger" aria-hidden="true">*</span></label>
          <input id="prix" name="prix" inputmode="numeric" class="form-control<?= invalid_class($errors, 'prix') ?>" value="<?= e($values['prix']) ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="prix"><?= e($errors['prix'] ?? '') ?></div>
        </div>
        <div class="col-sm-3">
          <label for="stock" class="form-label">Stock <span class="text-danger" aria-hidden="true">*</span></label>
          <input id="stock" name="stock" inputmode="numeric" class="form-control<?= invalid_class($errors, 'stock') ?>" value="<?= e($values['stock']) ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="stock"><?= e($errors['stock'] ?? '') ?></div>
        </div>
        <div class="col-12">
          <label for="description" class="form-label">Description</label>
          <textarea id="description" name="description" rows="3" class="form-control<?= invalid_class($errors, 'description') ?>"><?= e($values['description']) ?></textarea>
          <div class="invalid-feedback" data-error-for="description"><?= e($errors['description'] ?? '') ?></div>
        </div>
      </div>

      <p class="text-muted small mt-3 mb-0"><span class="text-danger" aria-hidden="true">*</span> Champ obligatoire. Le prix est en Ariary (nombre entier).</p>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit"><?= $edition ? 'Enregistrer' : 'Créer le produit' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/produits')) ?>">Annuler</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
