<?php /* Fiche détaillée : infos du client + ses commandes (chargées en UNE requête, sans N+1) */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <h1 class="h3 mb-0"><?= e(trim($customer['prenom'] . ' ' . $customer['nom'])) ?></h1>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?= e($back) ?>">Retour à la liste</a>
    <?php if (can('commandes.create')): ?>
      <a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle?client=' . $customer['id'])) ?>">Nouvelle commande</a>
    <?php endif; ?>
    <?php if (can('clients.edit')): ?>
      <a class="btn btn-outline-primary" href="<?= e(url('/clients/' . $customer['id'] . '/modifier')) ?>">Modifier</a>
    <?php endif; ?>
    <?php if (can('clients.delete')): ?>
      <a class="btn btn-outline-danger" href="<?= e(url('/clients/' . $customer['id'] . '/supprimer')) ?>">Supprimer</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">Coordonnées</h2>
      <dl class="mb-0">
        <dt>Téléphone</dt><dd><?= e($customer['telephone']) ?></dd>
        <dt>E-mail</dt><dd><?= $customer['email'] ? e($customer['email']) : '<span class="text-muted">Non renseigné</span>' ?></dd>
        <dt>Adresse</dt><dd><?= $customer['adresse'] ? e($customer['adresse']) : '<span class="text-muted">Non renseignée</span>' ?></dd>
        <dt>Client depuis le</dt><dd class="mb-0"><?= e(local_dt($customer['created_at'], 'd/m/Y')) ?></dd>
      </dl>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">Commandes (<?= count($orders) ?>)</h2>
      <?php if (empty($orders)): ?>
        <p class="text-muted mb-0">Ce client n'a pas encore passé de commande.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <caption class="visually-hidden">Commandes du client</caption>
            <thead><tr><th scope="col">N°</th><th scope="col">Date</th><th scope="col">Statut</th><th scope="col" class="text-end">Total</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <th scope="row"><?php if (Auth::canSeeOrder($o)): ?><a href="<?= e(url('/commandes/' . $o['id'])) ?>">#<?= (int)$o['id'] ?></a><?php else: ?>#<?= (int)$o['id'] ?><?php endif; ?></th>
                  <td><?= e(local_dt($o['created_at'])) ?></td>
                  <td><?= statut_badge($o['statut']) ?></td>
                  <td class="text-end"><?= e(money($o['total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div></div>
  </div>
</div>
