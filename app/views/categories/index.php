<h1 class="h3 mb-3">Catégories</h1>

<div class="row g-3">
  <div class="col-lg-7">
    <?php if (empty($categories)): ?>
      <div class="card card-body text-center py-5"><p class="h5 mb-0">Aucune catégorie pour le moment. Ajoutez la première avec le formulaire.</p></div>
    <?php else: ?>
      <div class="table-responsive card">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">Liste des catégories</caption>
          <thead><tr><th scope="col">Catégorie</th><th scope="col" class="text-end">Produits</th><th scope="col" class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <th scope="row"><?= e($c['nom']) ?></th>
                <td class="text-end"><?= (int)$c['nb_produits'] ?></td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/categories/' . $c['id'] . '/modifier')) ?>">Renommer</a>
                  <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/categories/' . $c['id'] . '/supprimer')) ?>">Supprimer</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-body">
      <h2 class="h5">Nouvelle catégorie</h2>
      <form method="post" action="<?= e(url('/categories')) ?>" data-validate="category" data-loading novalidate>
        <?= csrf_field() ?>
        <?= form_guard_field('category_new') ?>
        <div id="formStatus" class="alert d-none" role="alert"></div>
        <div class="mb-3">
          <label for="nom" class="form-label">Nom</label>
          <input id="nom" name="nom" class="form-control<?= invalid_class($errors, 'nom') ?>" value="<?= e($values['nom']) ?>" aria-required="true">
          <div class="invalid-feedback" data-error-for="nom"><?= e($errors['nom'] ?? '') ?></div>
        </div>
        <button class="btn btn-primary" type="submit">Ajouter</button>
      </form>
    </div></div>
  </div>
</div>
