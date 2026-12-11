<?php
/* Formulaire de commande (création ET modification). $order = null en création.
   Les lignes sont des tableaux parallèles product_id[] / quantite[]. Le JavaScript ajoute / retire des lignes
   et affiche un total indicatif ; le serveur revérifie tout (produits, quantités, stock) et recalcule le total. */
$edition = $order !== null;
$brouillon = !$edition || $order['statut'] === 'draft';   // les lignes ne sont modifiables que pour un brouillon
$action = $edition ? url('/commandes/' . $order['id'] . '/modifier') : url('/commandes/nouvelle');
?>
<h1 class="h3 mb-3"><?= $edition ? 'Modifier la commande n° ' . (int)$order['id'] : 'Nouvelle commande' ?></h1>

<form method="post" action="<?= e($action) ?>" data-loading data-order-form novalidate>
  <?= csrf_field() ?>
  <?php if (!$edition): ?><?= form_guard_field('order_new') ?><?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
      <strong>Erreur :</strong> la commande n'a pas été enregistrée. Corrigez les points signalés ci-dessous.
    </div>
  <?php endif; ?>

  <div class="card mb-3"><div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label for="customer_id" class="form-label">Client <span class="text-danger" aria-hidden="true">*</span></label>
        <?php if ($edition): ?>
          <?php foreach ($customers as $c) { if ((string)$c['id'] === (string)$values['customer_id']) { $nomClient = trim($c['prenom'] . ' ' . $c['nom']); } } ?>
          <p class="form-control-plaintext fw-semibold mb-0"><?= e($nomClient ?? trim($order['client_prenom'] . ' ' . $order['client_nom'])) ?></p>
        <?php else: ?>
          <select id="customer_id" name="customer_id" class="form-select<?= invalid_class($errors, 'customer_id') ?>" aria-required="true">
            <option value="">— Choisir un client —</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int)$c['id'] ?>"<?= (string)$c['id'] === (string)$values['customer_id'] ? ' selected' : '' ?>><?= e(trim($c['prenom'] . ' ' . $c['nom'])) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback d-block-if-invalid"><?= e($errors['customer_id'] ?? '') ?></div>
          <div class="form-text">Client absent de la liste ? <a href="<?= e(url('/clients/nouveau')) ?>">Créer un client</a>.</div>
        <?php endif; ?>
      </div>

      <?php if ($edition): ?>
        <div class="col-md-6">
          <label for="statut" class="form-label">Statut</label>
          <select id="statut" name="statut" class="form-select<?= invalid_class($errors, 'statut') ?>">
            <?php foreach ($choices as $s): ?>
              <option value="<?= e($s) ?>"<?= $values['statut'] === $s ? ' selected' : '' ?>><?= e(statut_label($s)) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['statut'] ?? '') ?></div>
          <?php if (!can('commandes.cancel')): ?><div class="form-text">Seul un gestionnaire peut annuler une commande.</div><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div></div>

  <div class="card mb-3"><div class="card-body">
    <h2 class="h5">Lignes de la commande</h2>
    <?php if (isset($errors['lignes'])): ?>
      <div class="alert alert-danger py-2" role="alert"><?= e($errors['lignes']) ?></div>
    <?php endif; ?>

    <?php if (!$brouillon): ?>
      <p class="text-muted mb-0">Les lignes ne sont plus modifiables : la commande n'est plus un brouillon.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle" id="lignes">
          <caption class="visually-hidden">Produits commandés</caption>
          <thead><tr><th scope="col">Produit</th><th scope="col" style="width:8rem">Quantité</th><th scope="col" class="text-end">Sous-total</th><th scope="col"><span class="visually-hidden">Retirer</span></th></tr></thead>
          <tbody data-lines>
            <?php foreach ($lignes as $l): ?>
              <tr data-line>
                <td>
                  <select name="product_id[]" class="form-select" aria-label="Produit">
                    <option value="">— Choisir un produit —</option>
                    <?php foreach ($products as $p): ?>
                      <option value="<?= (int)$p['id'] ?>" data-prix="<?= (int)$p['prix'] ?>"<?= (string)$p['id'] === (string)$l['product_id'] ? ' selected' : '' ?><?= (int)$p['stock'] === 0 ? ' disabled' : '' ?>>
                        <?= e($p['nom'] . ' — ' . money($p['prix']) . ' (stock : ' . $p['stock'] . ')') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input name="quantite[]" type="number" min="1" max="10000" inputmode="numeric" class="form-control" value="<?= e($l['quantite']) ?>" aria-label="Quantité"></td>
                <td class="text-end" data-subtotal>—</td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove-line>Retirer</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="2" class="text-end fw-bold">Total indicatif</td><td class="text-end fw-bold" data-total aria-live="polite">0 Ar</td><td></td></tr>
          </tfoot>
        </table>
      </div>
      <button type="button" class="btn btn-outline-primary" data-add-line>Ajouter une ligne</button>
    <?php endif; ?>
  </div></div>

  <div class="card mb-3"><div class="card-body">
    <label for="note" class="form-label">Note (facultatif)</label>
    <textarea id="note" name="note" rows="2" maxlength="500" class="form-control"><?= e($values['note']) ?></textarea>
  </div></div>

  <div class="d-flex gap-2">
    <button class="btn btn-primary" type="submit"><?= $edition ? 'Enregistrer les modifications' : 'Enregistrer la commande' ?></button>
    <a class="btn btn-outline-secondary" href="<?= e(url($edition ? '/commandes/' . $order['id'] : '/commandes')) ?>">Annuler</a>
  </div>
</form>
