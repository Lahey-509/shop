<?php /* Corbeille : restauration ou suppression DÉFINITIVE (administrateur) */ ?>
<h1 class="h3 mb-3">Corbeille</h1>
<p class="text-muted">Les éléments supprimés par les gestionnaires restent ici. Vous pouvez les restaurer ou les supprimer définitivement.</p>

<ul class="nav nav-tabs mb-3">
  <?php foreach ($entities as $key => $e2): ?>
    <li class="nav-item"><a class="nav-link<?= $type === $key ? ' active' : '' ?>"<?= $type === $key ? ' aria-current="page"' : '' ?> href="<?= e(url('/corbeille?type=' . $key)) ?>"><?= e($e2['titre']) ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if ($data['total'] === 0): ?>
  <div class="card card-body text-center py-5"><p class="h5 mb-0">La corbeille est vide pour cette catégorie.</p></div>
<?php else: ?>
  <div class="table-responsive card">
    <table class="table align-middle mb-0">
      <caption class="visually-hidden">Éléments supprimés</caption>
      <thead><tr><th scope="col">Élément</th><th scope="col">Supprimé le</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($data['rows'] as $r): ?>
          <tr>
            <th scope="row"><?= e($r['libelle']) ?></th>
            <td><?= e(local_dt($r['deleted_at'])) ?></td>
            <td class="text-end text-nowrap">
              <form method="post" action="<?= e(url('/corbeille/' . $type . '/' . $r['id'] . '/restaurer')) ?>" class="d-inline" data-loading>
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-primary" type="submit">Restaurer</button>
              </form>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/corbeille/' . $type . '/' . $r['id'] . '/supprimer')) ?>">Supprimer définitivement</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="mt-3"><?php include __DIR__ . '/../partials/pagination.php'; ?></div>
<?php endif; ?>
