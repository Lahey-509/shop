<?php /* Liste des clients : recherche, filtre, tri par colonne, pagination (tout côté serveur) */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Clients</h1>
  <?php if (can('clients.create')): ?>
    <a class="btn btn-primary" href="<?= e(url('/clients/nouveau')) ?>">Nouveau client</a>
  <?php endif; ?>
</div>

<form class="card card-body mb-3" method="get" action="<?= e(url('/clients')) ?>" role="search">
  <div class="row g-2 align-items-end">
    <div class="col-md-6">
      <label for="q" class="form-label">Rechercher</label>
      <input id="q" name="q" type="search" class="form-control" value="<?= e($q) ?>" placeholder="Nom, prénom, e-mail ou téléphone" data-debounce>
    </div>
    <div class="col-md-3">
      <label for="filtre" class="form-label">Commandes</label>
      <select id="filtre" name="filtre" class="form-select" data-autosubmit>
        <option value="">Tous les clients</option>
        <option value="avec"<?= $filtre === 'avec' ? ' selected' : '' ?>>Avec commandes</option>
        <option value="sans"<?= $filtre === 'sans' ? ' selected' : '' ?>>Sans commande</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-primary flex-grow-1" type="submit">Rechercher</button>
      <?php if ($q !== '' || $filtre !== ''): ?>
        <a class="btn btn-outline-secondary" href="<?= e(url('/clients')) ?>">Réinitialiser</a>
      <?php endif; ?>
    </div>
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="dir" value="<?= e($dir) ?>">
</form>

<p class="text-muted" aria-live="polite"><?= (int)$data['total'] ?> client<?= $data['total'] > 1 ? 's' : '' ?> trouvé<?= $data['total'] > 1 ? 's' : '' ?></p>

<?php if ($data['total'] === 0): ?>
  <?php /* État « liste vide » : on explique et on propose une action */ ?>
  <div class="card card-body text-center py-5">
    <?php if ($q !== '' || $filtre !== ''): ?>
      <p class="h5">Aucun client ne correspond à votre recherche.</p>
      <p><a class="btn btn-outline-primary" href="<?= e(url('/clients')) ?>">Effacer la recherche et les filtres</a></p>
    <?php else: ?>
      <p class="h5">Aucun client pour le moment.</p>
      <?php if (can('clients.create')): ?>
        <p><a class="btn btn-primary" href="<?= e(url('/clients/nouveau')) ?>">Créer le premier client</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-responsive card">
    <table class="table table-hover align-middle mb-0">
      <caption class="visually-hidden">Liste des clients</caption>
      <thead>
        <tr>
          <?= sort_th('Nom', 'nom', $sort, $dir) ?>
          <?= sort_th('Téléphone', 'telephone', $sort, $dir) ?>
          <?= sort_th('E-mail', 'email', $sort, $dir) ?>
          <?= sort_th('Commandes', 'nb_commandes', $sort, $dir, 'text-end') ?>
          <?= sort_th('Créé le', 'created_at', $sort, $dir) ?>
          <th scope="col" class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data['rows'] as $c): ?>
          <tr>
            <th scope="row" class="fw-semibold">
              <a href="<?= e(url('/clients/' . $c['id'])) ?>"><?= e(trim($c['prenom'] . ' ' . $c['nom'])) ?></a>
            </th>
            <td><?= e($c['telephone']) ?></td>
            <td><?= $c['email'] ? e($c['email']) : '<span class="text-muted">—</span>' ?></td>
            <td class="text-end"><?= (int)$c['nb_commandes'] ?></td>
            <td><?= e(local_dt($c['created_at'], 'd/m/Y')) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/clients/' . $c['id'])) ?>">Voir</a>
              <?php if (can('clients.edit')): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/clients/' . $c['id'] . '/modifier')) ?>">Modifier</a>
              <?php endif; ?>
              <?php if (can('clients.delete')): ?>
                <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/clients/' . $c['id'] . '/supprimer')) ?>">Supprimer</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="mt-3"><?php include __DIR__ . '/../partials/pagination.php'; ?></div>
<?php endif; ?>
