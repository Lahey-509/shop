<?php /* Page de confirmation : la suppression n'a lieu qu'après un POST explicite */ ?>
<h1 class="h3 mb-3">Supprimer le client</h1>
<div class="card border-danger" style="max-width: 40rem;">
  <div class="card-body p-4">
    <p class="mb-2">Voulez-vous vraiment supprimer <strong><?= e(trim($customer['prenom'] . ' ' . $customer['nom'])) ?></strong> ?</p>
    <?php if ($nbCommandes > 0): ?>
      <p class="text-muted">Ce client a <strong><?= (int)$nbCommandes ?> commande<?= $nbCommandes > 1 ? 's' : '' ?></strong>. Elles sont conservées dans l'historique, mais le client n'apparaîtra plus dans la liste.</p>
    <?php else: ?>
      <p class="text-muted">Ce client n'a aucune commande. Il n'apparaîtra plus dans la liste.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/clients/' . $customer['id'] . '/supprimer')) ?>" data-loading class="d-flex gap-2">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit">Oui, supprimer</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('/clients/' . $customer['id'])) ?>">Annuler</a>
    </form>
  </div>
</div>
