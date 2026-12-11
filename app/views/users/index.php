<?php /* Administration des comptes : rôle et activation. Réservé à l'administrateur. */ ?>
<h1 class="h3 mb-3">Comptes utilisateurs</h1>

<form class="card card-body mb-3" method="get" action="<?= e(url('/admin/utilisateurs')) ?>" role="search" data-search-form>
  <div class="row g-2 align-items-end">
    <div class="col-md-8">
      <label for="q" class="form-label">Rechercher</label>
      <input id="q" name="q" type="search" class="form-control" value="<?= e($q) ?>" placeholder="Nom, prénom ou e-mail" data-debounce>
    </div>
    <div class="col-md-4 d-flex gap-2">
      <button class="btn btn-primary flex-grow-1" type="submit">Rechercher</button>
      <?php if ($q !== ''): ?><a class="btn btn-outline-secondary" href="<?= e(url('/admin/utilisateurs')) ?>">Réinitialiser</a><?php endif; ?>
    </div>
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>"><input type="hidden" name="dir" value="<?= e($dir) ?>">
</form>

<p class="text-muted" aria-live="polite"><?= (int)$data['total'] ?> compte<?= $data['total'] > 1 ? 's' : '' ?></p>

<?php if ($data['total'] === 0): ?>
  <div class="card card-body text-center py-5"><p class="h5 mb-0">Aucun compte ne correspond à cette recherche.</p></div>
<?php else: ?>
  <div class="table-responsive card">
    <table class="table align-middle mb-0">
      <caption class="visually-hidden">Liste des comptes</caption>
      <thead><tr>
        <?= sort_th('Nom', 'nom', $sort, $dir) ?>
        <?= sort_th('E-mail', 'email', $sort, $dir) ?>
        <?= sort_th('Rôle', 'role', $sort, $dir) ?>
        <th scope="col">État</th>
        <th scope="col" class="text-end">Actions</th>
      </tr></thead>
      <tbody>
        <?php foreach ($data['rows'] as $u): $moi = (int)$u['id'] === Auth::id(); ?>
          <tr>
            <th scope="row"><?= e($u['prenom'] . ' ' . $u['nom']) ?><?= $moi ? ' <span class="badge text-bg-light">vous</span>' : '' ?></th>
            <td><?= e($u['email']) ?></td>
            <td>
              <form method="post" action="<?= e(url('/admin/utilisateurs/' . $u['id'] . '/role')) ?>" class="d-flex gap-1" data-loading>
                <?= csrf_field() ?>
                <label class="visually-hidden" for="role<?= (int)$u['id'] ?>">Rôle de <?= e($u['prenom'] . ' ' . $u['nom']) ?></label>
                <select id="role<?= (int)$u['id'] ?>" name="role" class="form-select form-select-sm"<?= $moi ? ' disabled' : '' ?>>
                  <?php foreach ($roles as $r): ?><option value="<?= e($r) ?>"<?= $u['role'] === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
                </select>
                <?php if (!$moi): ?><button class="btn btn-sm btn-outline-primary" type="submit">Appliquer</button><?php endif; ?>
              </form>
            </td>
            <td><?= (int)$u['actif'] === 1 ? '<span class="badge text-bg-success">Actif</span>' : '<span class="badge text-bg-secondary">Désactivé</span>' ?></td>
            <td class="text-end">
              <?php if (!$moi): ?>
                <form method="post" action="<?= e(url('/admin/utilisateurs/' . $u['id'] . '/actif')) ?>" data-loading>
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-outline-<?= (int)$u['actif'] === 1 ? 'danger' : 'success' ?>" type="submit"><?= (int)$u['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="mt-3"><?php include __DIR__ . '/../partials/pagination.php'; ?></div>
<?php endif; ?>
