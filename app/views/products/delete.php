<h1 class="h3 mb-3">Supprimer le produit</h1>
<div class="card border-danger" style="max-width: 40rem;">
  <div class="card-body p-4">
    <p class="mb-2">Voulez-vous vraiment supprimer <strong><?= e($product['nom']) ?></strong> ?</p>
    <p class="text-muted">Le produit disparaîtra du catalogue et ne pourra plus être commandé. Les commandes passées le conservent.</p>
    <form method="post" action="<?= e(url('/produits/' . $product['id'] . '/supprimer')) ?>" data-loading class="d-flex gap-2">
      <?= csrf_field() ?>
      <button class="btn btn-danger" type="submit">Oui, supprimer</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('/produits')) ?>">Annuler</a>
    </form>
  </div>
</div>
