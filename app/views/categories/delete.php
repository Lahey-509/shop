<h1 class="h3 mb-3">Supprimer la catégorie</h1>
<div class="card border-danger" style="max-width: 40rem;">
  <div class="card-body p-4">
    <p class="mb-2">Voulez-vous vraiment supprimer la catégorie <strong><?= e($category['nom']) ?></strong> ?</p>
    <?php if ($nbProduits > 0): ?>
      <div class="alert alert-warning">
        <strong>Suppression impossible :</strong> <?= (int)$nbProduits ?> produit<?= $nbProduits > 1 ? 's' : '' ?> (y compris les produits archivés) y <?= $nbProduits > 1 ? 'sont rattachés' : 'est rattaché' ?>.
        Déplacez-les vers une autre catégorie d'abord.
      </div>
      <a class="btn btn-outline-secondary" href="<?= e(url('/categories')) ?>">Retour aux catégories</a>
    <?php else: ?>
      <p class="text-muted">Cette catégorie est vide : elle sera supprimée définitivement.</p>
      <form method="post" action="<?= e(url('/categories/' . $category['id'] . '/supprimer')) ?>" data-loading class="d-flex gap-2">
        <?= csrf_field() ?>
        <button class="btn btn-danger" type="submit">Oui, supprimer</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('/categories')) ?>">Annuler</a>
      </form>
    <?php endif; ?>
  </div>
</div>
