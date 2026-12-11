<h1 class="h3 mb-3">Suppression définitive</h1>
<div class="card border-danger" style="max-width: 40rem;">
  <div class="card-body p-4">
    <p class="mb-2">Supprimer <strong>définitivement</strong> « <?= e($row['libelle']) ?> » ?</p>
    <p class="text-muted">Cette action est <strong>irréversible</strong>.
      <?php if ($type === 'clients'): ?>Elle est refusée si le client a encore des commandes (même à la corbeille).
      <?php elseif ($type === 'produits'): ?>Elle est refusée si le produit figure dans une commande.
      <?php else: ?>Les lignes de la commande seront supprimées avec elle.<?php endif; ?></p>
    <form method="post" action="<?= e(url('/corbeille/' . $type . '/' . $row['id'] . '/supprimer')) ?>" data-loading class="d-flex gap-2">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit">Oui, supprimer définitivement</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('/corbeille?type=' . $type)) ?>">Annuler</a>
    </form>
  </div>
</div>
