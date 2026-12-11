<?php /* Détail d'une commande : client, lignes (une requête avec JOIN) et total recalculé */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <h1 class="h3 mb-0">Commande n° <?= (int)$order['id'] ?> <?= statut_badge($order['statut']) ?></h1>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?= e($back) ?>">Retour à la liste</a>
    <?php if ($canEdit): ?>
      <a class="btn btn-primary" href="<?= e(url('/commandes/' . $order['id'] . '/modifier')) ?>">Modifier</a>
    <?php endif; ?>
    <?php if (can('commandes.delete')): ?>
      <a class="btn btn-outline-danger" href="<?= e(url('/commandes/' . $order['id'] . '/supprimer')) ?>">Supprimer</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">Informations</h2>
      <dl class="mb-0">
        <dt>Client</dt>
        <dd>
          <?php if (!$order['client_supprime'] && can('clients.view')): ?>
            <a href="<?= e(url('/clients/' . $order['customer_id'])) ?>"><?= e(trim($order['client_prenom'] . ' ' . $order['client_nom'])) ?></a>
          <?php else: ?>
            <?= e(trim($order['client_prenom'] . ' ' . $order['client_nom'])) ?><?= $order['client_supprime'] ? ' (supprimé)' : '' ?>
          <?php endif; ?>
          <div class="small text-muted"><?= e($order['client_telephone']) ?></div>
        </dd>
        <dt>Date</dt><dd><?= e(local_dt($order['created_at'])) ?></dd>
        <dt>Saisie par</dt><dd><?= e($order['employe_prenom'] . ' ' . $order['employe_nom']) ?></dd>
        <dt>Note</dt><dd class="mb-0"><?= $order['note'] ? nl2br(e($order['note'])) : '<span class="text-muted">Aucune</span>' ?></dd>
      </dl>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card h-100"><div class="card-body">
      <h2 class="h5">Lignes de la commande</h2>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">Lignes de la commande</caption>
          <thead><tr>
            <th scope="col">Produit</th><th scope="col" class="text-end">Prix unitaire</th>
            <th scope="col" class="text-end">Quantité</th><th scope="col" class="text-end">Sous-total</th>
          </tr></thead>
          <tbody>
            <?php foreach ($lines as $l): ?>
              <tr>
                <th scope="row"><?= e($l['produit']) ?></th>
                <td class="text-end"><?= e(money($l['unit_price'])) ?></td>
                <td class="text-end"><?= (int)$l['quantite'] ?></td>
                <td class="text-end"><?= e(money($l['sous_total'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr class="table-light"><th scope="row" colspan="3" class="text-end">Total</th><td class="text-end fw-bold"><?= e(money($order['total'])) ?></td></tr></tfoot>
        </table>
      </div>
    </div></div>
  </div>
</div>
