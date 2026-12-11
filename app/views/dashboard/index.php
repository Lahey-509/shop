<?php /* Tableau de bord : indicateurs clés, courbe d'évolution, alertes. Chaque chiffre indique sa règle de calcul. */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Tableau de bord</h1>
  <nav aria-label="Choix de la période">
    <div class="btn-group" role="group">
      <?php foreach ([7 => '7 jours', 30 => '30 jours', 90 => '90 jours'] as $j => $lib): ?>
        <a class="btn btn-<?= $jours === $j ? 'primary' : 'outline-primary' ?>" href="<?= e(url('/tableau-de-bord?jours=' . $j)) ?>"<?= $jours === $j ? ' aria-current="true"' : '' ?>><?= e($lib) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
</div>

<p class="text-muted">Période : du <?= e($depuis) ?> à aujourd'hui · données lues dans la base le <?= e($maj) ?>.</p>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <p class="kpi-label mb-1">Chiffre d'affaires</p>
    <p class="kpi-value mb-1"><?= e(money($kpis['ca'])) ?></p>
    <p class="small text-muted mb-0"><?= (int)$kpis['nb_commandes'] ?> commande<?= $kpis['nb_commandes'] > 1 ? 's' : '' ?> validée<?= $kpis['nb_commandes'] > 1 ? 's' : '' ?> ou livrée<?= $kpis['nb_commandes'] > 1 ? 's' : '' ?></p>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <p class="kpi-label mb-1">Commandes du jour</p>
    <p class="kpi-value mb-1"><?= (int)$kpis['du_jour'] ?></p>
    <p class="small text-muted mb-0">Saisies aujourd'hui, hors annulées</p>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <p class="kpi-label mb-1">En attente de traitement</p>
    <p class="kpi-value mb-1"><?= (int)$kpis['en_attente'] ?></p>
    <p class="small mb-0"><a href="<?= e(url('/commandes?statut=draft')) ?>">Brouillons</a> et <a href="<?= e(url('/commandes?statut=validated')) ?>">validées</a> à livrer</p>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <p class="kpi-label mb-1">Panier moyen</p>
    <p class="kpi-value mb-1"><?= e(money($kpis['panier_moyen'])) ?></p>
    <p class="small text-muted mb-0"><?= (int)$kpis['nouveaux_clients'] ?> nouveau<?= $kpis['nouveaux_clients'] > 1 ? 'x' : '' ?> client<?= $kpis['nouveaux_clients'] > 1 ? 's' : '' ?> sur la période</p>
  </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
  <h2 class="h5">Évolution du chiffre d'affaires par jour</h2>
  <?php if ($kpis['ca'] === 0): ?>
    <p class="text-muted mb-0">Aucune vente validée ou livrée sur cette période.</p>
  <?php else: ?>
    <?= svg_line_chart($labels, $values) ?>
    <details class="mt-2">
      <summary>Voir les valeurs sous forme de tableau</summary>
      <div class="table-responsive mt-2" style="max-height: 16rem; overflow:auto;">
        <table class="table table-sm mb-0">
          <caption class="visually-hidden">Chiffre d'affaires par jour</caption>
          <thead><tr><th scope="col">Jour</th><th scope="col" class="text-end">CA</th></tr></thead>
          <tbody>
            <?php foreach ($labels as $i => $d): ?>
              <tr><td><?= e(local_dt($d . ' 12:00:00', 'd/m/Y')) ?></td><td class="text-end"><?= e(money($values[$i])) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  <?php endif; ?>
</div></div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h5">Produits les plus vendus</h2>
    <?php if (empty($top)): ?>
      <p class="text-muted mb-0">Aucune vente sur la période.</p>
    <?php else: ?>
      <ol class="mb-0">
        <?php foreach ($top as $t): ?>
          <li><?= e($t['nom']) ?> — <strong><?= (int)$t['quantite'] ?></strong> vendu<?= $t['quantite'] > 1 ? 's' : '' ?> (<?= e(money($t['ca'])) ?>)</li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-body">
    <h2 class="h5">Alertes de stock</h2>
    <?php if (empty($alerts)): ?>
      <p class="text-muted mb-0">Aucun produit en rupture ou à stock faible.</p>
    <?php else: ?>
      <ul class="list-unstyled mb-2">
        <?php foreach ($alerts as $a): ?>
          <li class="mb-1">
            <?php if ((int)$a['stock'] === 0): ?><span class="badge text-bg-danger">Rupture</span><?php else: ?><span class="badge text-bg-warning">Stock faible</span><?php endif; ?>
            <?= e($a['nom']) ?> <span class="text-muted">(stock : <?= (int)$a['stock'] ?>)</span>
          </li>
        <?php endforeach; ?>
      </ul>
      <a href="<?= e(url('/produits?stock=faible')) ?>">Voir les produits à stock faible</a>
    <?php endif; ?>
  </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
  <h2 class="h5">Raccourcis</h2>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle')) ?>">Nouvelle commande</a>
    <a class="btn btn-outline-primary" href="<?= e(url('/clients/nouveau')) ?>">Nouveau client</a>
    <a class="btn btn-outline-primary" href="<?= e(url('/produits')) ?>">Voir les produits</a>
  </div>
</div></div>

<p class="small text-muted">
  Source : table des commandes. Le chiffre d'affaires compte les commandes <strong>validées et livrées</strong> (ni brouillons, ni annulées, ni supprimées) ;
  c'est le même calcul que « CA de la sélection » dans la liste des commandes, qui permet de recouper ces chiffres.
  Répartition des commandes de la période :
  <?php foreach ($statuts as $s => $nb): ?><?= e(statut_label($s)) ?> <?= (int)$nb ?> · <?php endforeach; ?>
</p>
