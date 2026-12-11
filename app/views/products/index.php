<?php /* Liste des produits : recherche, filtre catégorie + stock, tri, pagination */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Produits</h1>
  <?php if (can('produits.manage')): ?>
    <a class="btn btn-primary" href="<?= e(url('/produits/nouveau')) ?>">Nouveau produit</a>
  <?php endif; ?>
</div>

<form class="card card-body mb-3" method="get" action="<?= e(url('/produits')) ?>" role="search">
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label for="q" class="form-label">Rechercher</label>
      <input id="q" name="q" type="search" class="form-control" value="<?= e($q) ?>" placeholder="Nom ou description" data-debounce>
    </div>
    <div class="col-md-3">
      <label for="categorie" class="form-label">Catégorie</label>
      <select id="categorie" name="categorie" class="form-select" data-autosubmit>
        <option value="0">Toutes</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === $cat ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label for="stock" class="form-label">Stock</label>
      <select id="stock" name="stock" class="form-select" data-autosubmit>
        <option value="">Tous</option>
        <option value="rupture"<?= $stock === 'rupture' ? ' selected' : '' ?>>En rupture</option>
        <option value="faible"<?= $stock === 'faible' ? ' selected' : '' ?>>Stock faible</option>
        <option value="ok"<?= $stock === 'ok' ? ' selected' : '' ?>>Stock suffisant</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-primary flex-grow-1" type="submit">Rechercher</button>
      <?php if ($q !== '' || $cat > 0 || $stock !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(url('/produits')) ?>">Réinitialiser</a>
      <?php endif; ?>
    </div>
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="dir" value="<?= e($dir) ?>">
</form>

<p class="text-muted" aria-live="polite"><?= (int)$data['total'] ?> produit<?= $data['total'] > 1 ? 's' : '' ?> trouvé<?= $data['total'] > 1 ? 's' : '' ?></p>

<?php if ($data['total'] === 0): ?>
  <div class="card card-body text-center py-5">
    <?php if ($q !== '' || $cat > 0 || $stock !== ''): ?>
      <p class="h5">Aucun produit ne correspond à votre recherche.</p>
      <p><a class="btn btn-outline-primary" href="<?= e(url('/produits')) ?>">Effacer la recherche et les filtres</a></p>
    <?php else: ?>
      <p class="h5">Aucun produit pour le moment.</p>
      <?php if (can('produits.manage')): ?>
        <p><a class="btn btn-primary" href="<?= e(url('/produits/nouveau')) ?>">Ajouter le premier produit</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php else: ?>
  <?php $seuil = (int)config('stock_faible', 5); ?>
  <div class="table-responsive card">
    <table class="table table-hover align-middle mb-0">
      <caption class="visually-hidden">Liste des produits</caption>
      <thead>
        <tr>
          <?= sort_th('Produit', 'nom', $sort, $dir) ?>
          <?= sort_th('Catégorie', 'categorie', $sort, $dir) ?>
          <?= sort_th('Prix', 'prix', $sort, $dir, 'text-end') ?>
          <?= sort_th('Stock', 'stock', $sort, $dir, 'text-end') ?>
          <?php if (can('produits.manage')): ?><th scope="col" class="text-end">Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data['rows'] as $p): ?>
          <tr>
            <th scope="row" class="fw-semibold"><?= e($p['nom']) ?>
              <?php if ($p['description']): ?><div class="small text-muted fw-normal"><?= e($p['description']) ?></div><?php endif; ?>
            </th>
            <td><?= e($p['categorie']) ?></td>
            <td class="text-end"><?= e(money($p['prix'])) ?></td>
            <td class="text-end">
              <?= (int)$p['stock'] ?>
              <?php if ((int)$p['stock'] === 0): ?><span class="badge text-bg-danger">Rupture</span>
              <?php elseif ((int)$p['stock'] <= $seuil): ?><span class="badge text-bg-warning">Stock faible</span><?php endif; ?>
            </td>
            <?php if (can('produits.manage')): ?>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/produits/' . $p['id'] . '/modifier')) ?>">Modifier</a>
                <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/produits/' . $p['id'] . '/supprimer')) ?>">Supprimer</a>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="mt-3"><?php include __DIR__ . '/../partials/pagination.php'; ?></div>
<?php endif; ?>
