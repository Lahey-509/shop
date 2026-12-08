<?php
class CommandeController {
    const TOTAL = '(SELECT SUM(prix_unitaire*quantite) FROM ligne_commande WHERE commande_id=c.id)';
    const VENDU = "c.statut IN('validee','livree')";

    // Un « utilisateur » ne voit que les commandes qu'il a saisies
    private static function portee(): string {
        droit();
        return $_SESSION['user']['role'] === 'utilisateur' ? 'c.utilisateur_id='.(int)$_SESSION['user']['id'] : '1=1';
    }
    public static function tableau() {
        $moi = self::portee();
        $j = (int)(Flight::request()->query['jours'] ?? 30); if (!in_array($j, [7,30,90])) $j = 30;
        $auj = Db::q("SELECT date('now','+3 hours')")->fetchColumn();
        $debut = date('Y-m-d', strtotime("$auj -".($j-1).' days'));
        $ou = "$moi AND date(c.created_at)>=?"; $v = self::VENDU; $t = self::TOTAL;
        $kpi = Db::q("SELECT COALESCE(SUM($t),0) ca, COUNT(*) n FROM commande c WHERE $ou AND $v", [$debut])->fetch();
        $jours = [];
        for ($i = 0; $i < $j; $i++) $jours[date('Y-m-d', strtotime("$debut +$i days"))] = 0;
        foreach (Db::q("SELECT date(c.created_at) d, SUM($t) m FROM commande c WHERE $ou AND $v GROUP BY d", [$debut]) as $r) $jours[$r['d']] = (int)$r['m'];
        page('tableau', ['j'=>$j, 'kpi'=>$kpi, 'jours'=>$jours,
            'auj'=>Db::q("SELECT COUNT(*) FROM commande c WHERE $moi AND date(created_at)=? AND statut<>'annulee'", [$auj])->fetchColumn(),
            'attente'=>Db::q("SELECT COUNT(*) FROM commande c WHERE $moi AND statut IN('brouillon','validee')")->fetchColumn(),
            'top'=>Db::q("SELECT p.designation, SUM(l.quantite) q, SUM(l.quantite*l.prix_unitaire) m FROM ligne_commande l JOIN commande c ON c.id=l.commande_id JOIN produit p ON p.id=l.produit_id WHERE $ou AND $v GROUP BY p.id ORDER BY q DESC LIMIT 5", [$debut])->fetchAll(),
            'alertes'=>Db::q('SELECT * FROM produit WHERE quantite_stock<5 ORDER BY quantite_stock')->fetchAll()]);
    }
    public static function index() {
        $ou = [self::portee()]; $p = []; $f = Flight::request()->query->getData();
        $f = array_map(fn($x) => is_string($x) ? trim($x) : '', $f);
        $filtres = ['q'=>'(cl.nom LIKE ? OR c.id=?)', 'statut'=>'c.statut=?', 'du'=>'date(c.created_at)>=?', 'au'=>'date(c.created_at)<=?',
            'categorie'=>'EXISTS(SELECT 1 FROM ligne_commande l JOIN produit pr ON pr.id=l.produit_id WHERE l.commande_id=c.id AND pr.categorie_id=?)'];
        foreach ($filtres as $k => $sql) if (($f[$k] ?? '') !== '') { $ou[] = $sql; if ($k === 'q') array_push($p, "%{$f[$k]}%", ltrim($f[$k], '#')); else $p[] = $f[$k]; }
        $de = 'FROM commande c JOIN client cl ON cl.id=c.client_id WHERE '.implode(' AND ', $ou);
        $n = Db::q("SELECT COUNT(*) $de", $p)->fetchColumn(); $pages = max(1, (int)ceil($n/10)); $page = min($pages, max(1, (int)($f['page'] ?? 1)));
        page('commandes', ['f'=>$f, 'n'=>$n, 'pages'=>$pages, 'page'=>$page,
            'ca'=>Db::q('SELECT SUM('.self::TOTAL.") $de AND ".self::VENDU, $p)->fetchColumn(),
            'liste'=>Db::q("SELECT c.*, cl.nom client $de ORDER BY c.created_at DESC, c.id DESC LIMIT 10 OFFSET ".(($page-1)*10), $p)->fetchAll(),
            'cats'=>Db::q('SELECT * FROM categorie ORDER BY nom')->fetchAll()]);
    }
    public static function form() {
        droit();
        page('commande_form', ['clients'=>Db::q('SELECT * FROM client ORDER BY nom')->fetchAll(), 'produits'=>Db::q('SELECT * FROM produit ORDER BY designation')->fetchAll()]);
    }
    public static function save() {
        droit(); $d = Flight::request()->data; $client = (int)$d['client_id']; $lignes = [];
        foreach ((array)$d['produit'] as $i => $id) { $q = (int)(((array)$d['quantite'])[$i] ?? 0); if ((int)$id && $q > 0) $lignes[] = [(int)$id, $q]; }
        $ok = $lignes && Db::q('SELECT 1 FROM client WHERE id=?', [$client])->fetch();
        foreach ($lignes as [$id]) $ok = $ok && Db::q('SELECT 1 FROM produit WHERE id=?', [$id])->fetch();
        if (!$ok) go('/commandes/nouvelle', 'Choisissez un client et au moins un produit.', 'error');
        Db::get()->beginTransaction();
        Db::q('INSERT INTO commande(client_id,utilisateur_id,note) VALUES(?,?,?)', [$client, $_SESSION['user']['id'], post('note')]);
        $cmd = Db::get()->lastInsertId();
        foreach ($lignes as [$id, $q]) Db::q('INSERT INTO ligne_commande(commande_id,produit_id,prix_unitaire,quantite) SELECT ?,id,prix,? FROM produit WHERE id=?', [$cmd, $q, $id]);
        Db::get()->commit(); go("/commandes/$cmd", 'Commande enregistrée.');
    }
    private static function trouver($id): array {
        $c = Db::q('SELECT c.*, cl.nom client FROM commande c JOIN client cl ON cl.id=c.client_id WHERE c.id=? AND '.self::portee(), [$id])->fetch();
        if (!$c) Flight::halt(404, 'Commande introuvable (404)');
        return $c;
    }
    private static function lignes($id): array { return Db::q('SELECT l.*, p.designation FROM ligne_commande l JOIN produit p ON p.id=l.produit_id WHERE commande_id=?', [$id])->fetchAll(); }
    public static function show($id) { page('commande', ['c'=>self::trouver($id), 'lignes'=>self::lignes($id)]); }
    // Le stock sort à la validation et revient si une commande validée est annulée
    public static function statut($id) {
        droit(2); $c = self::trouver($id); $s = post('statut');
        $permis = ['brouillon'=>['validee','annulee'], 'validee'=>['livree','annulee']];
        if (!in_array($s, $permis[$c['statut']] ?? [])) go("/commandes/$id", 'Changement impossible.', 'error');
        Db::get()->beginTransaction();
        $sens = $s === 'validee' ? -1 : ($s === 'annulee' && $c['statut'] === 'validee' ? 1 : 0);
        if ($sens) foreach (self::lignes($id) as $l) {
            if (!Db::q('UPDATE produit SET quantite_stock=quantite_stock+? WHERE id=? AND quantite_stock+?>=0', [$sens*$l['quantite'], $l['produit_id'], $sens*$l['quantite']])->rowCount()) {
                Db::get()->rollBack(); go("/commandes/$id", 'Stock insuffisant.', 'error');
            }
        }
        Db::q('UPDATE commande SET statut=? WHERE id=?', [$s, $id]); Db::get()->commit(); go("/commandes/$id", 'Statut mis à jour.');
    }
    public static function produits() { droit(); page('liste', ['titre'=>'Produits', 'lignes'=>Db::q('SELECT p.designation Produit, c.nom Catégorie, p.prix "Prix (Ar)", p.quantite_stock Stock FROM produit p JOIN categorie c ON c.id=p.categorie_id ORDER BY 1')->fetchAll()]); }
    public static function categories() { droit(); page('liste', ['titre'=>'Catégories', 'lignes'=>Db::q('SELECT c.nom Catégorie, COUNT(p.id) Produits FROM categorie c LEFT JOIN produit p ON p.categorie_id=c.id GROUP BY c.id ORDER BY 1')->fetchAll()]); }
}
