<?php
/* Liste des commandes : recherche (avec délai), filtres statut / catégorie / dates, tri, pagination.
   Tous les paramètres restent dans l'adresse : la page peut être partagée, rafraîchie ou rouverte avec « retour ». */
$filtresActifs = $f['q'] !== '' || $f['statut'] !== '' || $f['categorie'] > 0 || $f['date_from'] !== '' || $f['date_to'] !== '' || $f['customer_id'] > 0;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Commandes</h1>
  <?php if (can('commandes.create')): ?>
    <a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle')) ?>">Nouvelle commande</a>
  <?php endif; ?>
</div>

<?php if ($onlyMine): ?>
  <p class="text-muted">Vous voyez uniquement les commandes que vous avez saisies.</p>
<?php endif; ?>

<form class="card card-body mb-3" method="get" action="<?= e(url('/commandes')) ?>" role="search" data-search-form>
  <div class="row g-2 align-items-end">
    <div class="col-md-4">
      <label for="q" class="form-label">Rechercher</label>
      <input id="q" name="q" type="search" class="form-control" value="<?= e($f['q']) ?>" placeholder="N° de commande ou nom du client" data-debounce>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="statut" class="form-label">Statut</label>
      <select id="statut" name="statut" class="form-select" data-autosubmit>
        <option value="">Tous</option>
        <?php foreach (OrderRepository::STATUTS as $s): ?>
          <option value="<?= e($s) ?>"<?= $f['statut'] === $s ? ' selected' : '' ?>><?= e(statut_label($s)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="categorie" class="form-label">Catégorie</label>
      <select id="categorie" name="categorie" class="form-select" data-autosubmit>
        <option value="0">Toutes</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === (int)$f['categorie'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="du" class="form-label">Du</label>
      <input id="du" name="du" type="date" class="form-control" value="<?= e($f['date_from']) ?>" data-autosubmit>
    </div>
    <div class="col-sm-6 col-md-2">
      <label for="au" class="form-label">Au</label>
      <input id="au" name="au" type="date" class="form-control" value="<?= e($f['date_to']) ?>" data-autosubmit>
    </div>
  </div>
  <div class="d-flex gap-2 mt-3">
    <button class="btn btn-primary" type="submit">Appliquer</button>
    <?php if ($filtresActifs): ?>
      <a class="btn btn-outline-secondary" href="<?= e(url('/commandes')) ?>">Réinitialiser</a>
    <?php endif; ?>
  </div>
  <?php if ($customerFilter): ?>
    <input type="hidden" name="client" value="<?= (int)$customerFilter['id'] ?>">
    <p class="mt-3 mb-0">Client : <strong><?= e(trim($customerFilter['prenom'] . ' ' . $customerFilter['nom'])) ?></strong></p>
  <?php endif; ?>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="dir" value="<?= e($dir) ?>">
</form>

<div class="d-flex flex-wrap justify-content-between gap-2 text-muted" aria-live="polite">
  <span><?= (int)$data['total'] ?> commande<?= $data['total'] > 1 ? 's' : '' ?> trouvée<?= $data['total'] > 1 ? 's' : '' ?></span>
  <?php /* Même définition que le tableau de bord : commandes validées + livrées de la sélection (toutes pages) */ ?>
  <span>CA de la sélection (validées + livrées) : <strong><?= e(money($revenue)) ?></strong></span>
</div>

<?php if ($data['total'] === 0): ?>
  <div class="card card-body text-center py-5 mt-2">
    <?php if ($filtresActifs): ?>
      <p class="h5">Aucune commande ne correspond à ces critères.</p>
      <p><a class="btn btn-outline-primary" href="<?= e(url('/commandes')) ?>">Effacer la recherche et les filtres</a></p>
    <?php else: ?>
      <p class="h5">Aucune commande pour le moment.</p>
      <?php if (can('commandes.create')): ?>
        <p><a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle')) ?>">Saisir la première commande</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="table-responsive card mt-2">
    <table class="table table-hover align-middle mb-0">
      <caption class="visually-hidden">Liste des commandes</caption>
      <thead>
        <tr>
          <?= sort_th('N°', 'id', $sort, $dir) ?>
          <?= sort_th('Date', 'created_at', $sort, $dir) ?>
          <?= sort_th('Client', 'client', $sort, $dir) ?>
          <?= sort_th('Statut', 'statut', $sort, $dir) ?>
          <?= sort_th('Total', 'total', $sort, $dir, 'text-end') ?>
          <?php if (can('commandes.view_all')): ?><th scope="col">Saisie par</th><?php endif; ?>
          <th scope="col" class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data['rows'] as $o): ?>
          <tr>
            <th scope="row"><a href="<?= e(url('/commandes/' . $o['id'])) ?>">#<?= (int)$o['id'] ?></a></th>
            <td><?= e(local_dt($o['created_at'])) ?></td>
            <td><?= e(trim($o['client_prenom'] . ' ' . $o['client_nom'])) ?><?= $o['client_supprime'] ? ' <span class="text-muted">(supprimé)</span>' : '' ?></td>
            <td><?= statut_badge($o['statut']) ?></td>
            <td class="text-end"><?= e(money($o['total'])) ?></td>
            <?php if (can('commandes.view_all')): ?><td><?= e($o['employe_prenom'] . ' ' . $o['employe_nom']) ?></td><?php endif; ?>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/commandes/' . $o['id'])) ?>">Voir</a>
              <?php if (Auth::canEditOrder($o)): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/commandes/' . $o['id'] . '/modifier')) ?>">Modifier</a>
              <?php endif; ?>
              <?php if (can('commandes.delete')): ?>
                <a class="btn btn-sm btn-outline-danger" href="<?= e(url('/commandes/' . $o['id'] . '/supprimer')) ?>">Supprimer</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="mt-3"><?php include __DIR__ . '/../partials/pagination.php'; ?></div>
<?php endif; ?>
