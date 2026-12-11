<h1 class="h3 mb-3">Supprimer la commande</h1>
<div class="card border-danger" style="max-width: 40rem;">
  <div class="card-body p-4">
    <p class="mb-2">Voulez-vous vraiment supprimer la <strong>commande n° <?= (int)$order['id'] ?></strong> de <?= e(trim($order['client_prenom'] . ' ' . $order['client_nom'])) ?> (<?= e(money($order['total'])) ?>, <?= e(statut_label($order['statut'])) ?>) ?</p>
    <p class="text-muted">Elle est placée dans la corbeille : l'administrateur peut la restaurer ou la supprimer définitivement.
      <?php if (in_array($order['statut'], ['draft', 'validated'], true)): ?>Les produits réservés sont remis en stock.<?php endif; ?></p>
    <form method="post" action="<?= e(url('/commandes/' . $order['id'] . '/supprimer')) ?>" data-loading class="d-flex gap-2">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit">Oui, supprimer</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('/commandes/' . $order['id'])) ?>">Annuler</a>
    </form>
  </div>
</div>
