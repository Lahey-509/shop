<h1>Nouvelle commande</h1><form method="post"><?= csrf() ?>
<div class="card card-body mb-3"><label>Client *</label><select class="form-select" name="client_id" required><option value="">— Choisir un client —</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nom']) ?></option><?php endforeach ?></select></div>
<div class="card card-body mb-3"><h5>Lignes de la commande</h5><div id="lignes"><div class="row g-2 mb-2 ligne"><div class="col-12 col-md-7"><select class="form-select" name="produit[]" required><option value="" data-prix="0">— Choisir un produit —</option><?php foreach ($produits as $p): ?><option value="<?= $p['id'] ?>" data-prix="<?= $p['prix'] ?>"><?= e($p['designation']) ?> — <?= ar($p['prix']) ?></option><?php endforeach ?></select></div><div class="col-4 col-md-2"><input class="form-control" type="number" name="quantite[]" value="1" min="1" required></div><div class="col-4 col-md-2 sous pt-2"></div><div class="col-4 col-md-1"><button type="button" class="btn btn-outline-danger retirer">Retirer</button></div></div></div>
<p class="text-end fw-bold">Total indicatif : <span id="total">0 Ar</span></p><div><button type="button" id="plus" class="btn btn-outline-primary">Ajouter une ligne</button></div></div>
<div class="card card-body mb-3"><label>Note (facultatif)</label><textarea class="form-control" name="note"></textarea></div>
<button class="btn btn-primary">Enregistrer la commande</button> <a class="btn btn-outline-secondary" href="<?= url('/commandes') ?>">Annuler</a></form>
<script>
const box=document.getElementById('lignes'),modele=box.firstElementChild.cloneNode(true),fmt=n=>n.toLocaleString('fr-FR')+' Ar';
function calc(){let t=0;box.querySelectorAll('.ligne').forEach(l=>{const m=l.querySelector('select').selectedOptions[0].dataset.prix*l.querySelector('input').value;t+=m;l.querySelector('.sous').textContent=fmt(m)});document.getElementById('total').textContent=fmt(t)}
box.oninput=calc;box.onclick=e=>{if(e.target.matches('.retirer')&&box.children.length>1){e.target.closest('.ligne').remove();calc()}};
document.getElementById('plus').onclick=()=>{box.append(modele.cloneNode(true));calc()};calc();
</script>
