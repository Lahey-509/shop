<?php
/**
 * Statistiques du tableau de bord. Règles de calcul (rappelées sur la page) :
 *  - le chiffre d'affaires (CA) compte les commandes VALIDÉES et LIVRÉES, ni les brouillons ni les annulées ;
 *  - la période commence à minuit (heure locale) il y a (N-1) jours, converti en UTC ;
 *  - le total d'une commande utilise la même expression SQL (OrderRepository::TOTAL_SQL) que les listes.
 */
class DashboardRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Début de période (UTC) : minuit local il y a ($jours - 1) jours. */
    public static function sinceUtc($jours)
    {
        $localNow = time() + tz_offset();
        $localMidnight = strtotime(gmdate('Y-m-d', $localNow) . ' 00:00:00 UTC') - ($jours - 1) * 86400;
        return gmdate('Y-m-d H:i:s', $localMidnight - tz_offset());
    }

    /** Indicateurs clés de la période. */
    public function kpis($jours)
    {
        $since = self::sinceUtc($jours);
        $ca = OrderRepository::CA_STATUTS;

        // Requête principale : chiffre d'affaires et nombre de commandes comptabilisées sur la période
        $st = $this->pdo->prepare(
            'SELECT COALESCE(SUM(' . OrderRepository::TOTAL_SQL . '), 0) AS ca, COUNT(*) AS nb
             FROM orders o
             WHERE o.deleted_at IS NULL AND o.statut IN ' . $ca . ' AND o.created_at >= :since'
        );
        $st->execute([':since' => $since]);
        $r = $st->fetch();

        // Commandes du jour (toutes celles saisies aujourd'hui, hors annulées et supprimées)
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND statut <> 'cancelled' AND created_at >= ?"
        );
        $st->execute([self::sinceUtc(1)]);
        $duJour = (int)$st->fetchColumn();

        $st = $this->pdo->prepare('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND created_at >= ?');
        $st->execute([$since]);
        $nouveauxClients = (int)$st->fetchColumn();

        // « En attente de traitement » : brouillons + validées (pas encore livrées), toutes périodes
        $enAttente = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM orders WHERE statut IN ('draft', 'validated') AND deleted_at IS NULL"
        )->fetchColumn();

        $nb = (int)$r['nb'];
        return [
            'ca'               => (int)$r['ca'],
            'nb_commandes'     => $nb,
            'du_jour'          => $duJour,
            'panier_moyen'     => $nb > 0 ? (int)round($r['ca'] / $nb) : 0,
            'nouveaux_clients' => $nouveauxClients,
            'en_attente'       => $enAttente,
        ];
    }

    /** Chiffre d'affaires par jour local, avec les jours sans vente à zéro. */
    public function revenuePerDay($jours)
    {
        $since = self::sinceUtc($jours);
        $off = (int)tz_offset();
        $mod = ($off >= 0 ? '+' : '-') . abs($off) . ' seconds';

        $st = $this->pdo->prepare(
            'SELECT date(o.created_at, :mod) AS jour, SUM(' . OrderRepository::TOTAL_SQL . ') AS ca
             FROM orders o
             WHERE o.deleted_at IS NULL AND o.statut IN ' . OrderRepository::CA_STATUTS . ' AND o.created_at >= :since
             GROUP BY jour'
        );
        $st->execute([':mod' => $mod, ':since' => $since]);
        $parJour = [];
        foreach ($st->fetchAll() as $row) {
            $parJour[$row['jour']] = (int)$row['ca'];
        }

        $labels = [];
        $values = [];
        $debut = strtotime(gmdate('Y-m-d', time() + $off) . ' UTC') - ($jours - 1) * 86400;
        for ($i = 0; $i < $jours; $i++) {
            $d = gmdate('Y-m-d', $debut + $i * 86400);
            $labels[] = $d;
            $values[] = $parJour[$d] ?? 0;
        }
        return [$labels, $values];
    }

    /** Les produits les plus vendus de la période (en quantité), commandes comptabilisées seulement. */
    public function topProducts($jours, $limit = 5)
    {
        $st = $this->pdo->prepare(
            'SELECT p.id, p.nom, SUM(l.quantite) AS quantite, SUM(l.quantite * l.unit_price) AS ca
             FROM order_lines l
             JOIN orders o ON o.id = l.order_id
             JOIN products p ON p.id = l.product_id
             WHERE o.deleted_at IS NULL AND o.statut IN ' . OrderRepository::CA_STATUTS . ' AND o.created_at >= ?
             GROUP BY p.id, p.nom ORDER BY quantite DESC, ca DESC LIMIT ' . (int)$limit
        );
        $st->execute([self::sinceUtc($jours)]);
        return $st->fetchAll();
    }

    /** Alertes : produits en rupture ou à stock faible. */
    public function stockAlerts($limit = 6)
    {
        $st = $this->pdo->prepare(
            'SELECT id, nom, stock FROM products WHERE deleted_at IS NULL AND stock <= ? ORDER BY stock ASC, nom LIMIT ' . (int)$limit
        );
        $st->execute([(int)config('stock_faible', 5)]);
        return $st->fetchAll();
    }

    /** Répartition des commandes de la période par statut (toutes, annulées incluses). */
    public function statusBreakdown($jours)
    {
        $st = $this->pdo->prepare(
            'SELECT statut, COUNT(*) AS nb FROM orders WHERE deleted_at IS NULL AND created_at >= ? GROUP BY statut'
        );
        $st->execute([self::sinceUtc($jours)]);
        $res = [];
        foreach ($st->fetchAll() as $r) {
            $res[$r['statut']] = (int)$r['nb'];
        }
        return $res;
    }
}
