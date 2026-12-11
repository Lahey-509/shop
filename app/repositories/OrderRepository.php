<?php
/**
 * Accès aux commandes et à leurs lignes.
 * Le total d'une commande n'est jamais stocké : il est RECALCULÉ à chaque lecture par
 * SUM(quantite * unit_price). Ainsi, quand les lignes changent, le total est forcément juste.
 * La même expression (TOTAL_SQL) sert aux listes ET au tableau de bord -> les chiffres concordent.
 */
class OrderRepository
{
    /** Expression SQL du total d'une commande (alias de table : o). */
    const TOTAL_SQL = '(SELECT COALESCE(SUM(l.quantite * l.unit_price), 0) FROM order_lines l WHERE l.order_id = o.id)';

    /** Statuts comptés dans le chiffre d'affaires : commandes validées et livrées (ni brouillons, ni annulées). */
    const CA_STATUTS = "('validated', 'delivered')";

    const STATUTS = ['draft', 'validated', 'delivered', 'cancelled'];

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static $sorts = [
        'id'         => 'o.id',
        'created_at' => 'o.created_at',
        'client'     => 'c.nom COLLATE NOCASE',
        'total'      => 'total',
        'statut'     => 'o.statut',
    ];

    /** Début de journée locale 'Y-m-d' -> instant UTC 'Y-m-d H:i:s' (les dates sont stockées en UTC). */
    public static function localDayToUtc($ymd, $finDeJournee = false)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$ymd) || !strtotime($ymd . ' UTC')) {
            return null;
        }
        $t = strtotime($ymd . ' 00:00:00 UTC') - tz_offset() + ($finDeJournee ? 86400 : 0);
        return gmdate('Y-m-d H:i:s', $t);
    }

    /**
     * Construit la clause WHERE à partir des filtres. Utilisée par la liste ET par le calcul
     * du chiffre d'affaires de la sélection : les deux voient exactement les mêmes commandes.
     * $f : q, statut, customer_id, owner_id, categorie, date_from, date_to
     */
    private function buildWhere(array $f)
    {
        $where = ['o.deleted_at IS NULL'];
        $p = [];

        if (!empty($f['owner_id'])) {
            // Propriété des données : l'Utilisateur ne voit que ses commandes
            $where[] = 'o.user_id = :owner';
            $p[':owner'] = (int)$f['owner_id'];
        }
        if (($f['q'] ?? '') !== '') {
            // Recherche par numéro de commande OU par nom/prénom du client
            $where[] = "(o.id = :num OR c.nom LIKE :q ESCAPE '\\' OR c.prenom LIKE :q ESCAPE '\\')";
            $p[':num'] = ctype_digit($f['q']) ? (int)$f['q'] : 0;
            $p[':q'] = Paginator::like($f['q']);
        }
        if (in_array($f['statut'] ?? '', self::STATUTS, true)) {
            $where[] = 'o.statut = :statut';
            $p[':statut'] = $f['statut'];
        }
        if (($f['customer_id'] ?? 0) > 0) {
            $where[] = 'o.customer_id = :cust';
            $p[':cust'] = (int)$f['customer_id'];
        }
        if (($f['categorie'] ?? 0) > 0) {
            // Commandes contenant au moins un produit de cette catégorie
            $where[] = 'EXISTS (SELECT 1 FROM order_lines fl JOIN products fp ON fp.id = fl.product_id
                                WHERE fl.order_id = o.id AND fp.category_id = :cat)';
            $p[':cat'] = (int)$f['categorie'];
        }
        if (($d = self::localDayToUtc($f['date_from'] ?? '')) !== null) {
            $where[] = 'o.created_at >= :dfrom';
            $p[':dfrom'] = $d;
        }
        if (($d = self::localDayToUtc($f['date_to'] ?? '', true)) !== null) {
            $where[] = 'o.created_at < :dto';
            $p[':dto'] = $d;
        }
        return [implode(' AND ', $where), $p];
    }

    private const FROM = 'FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id';

    /** Liste paginée : filtres, recherche, tri. Tout est fait en SQL, rien n'est trié en PHP. */
    public function paginate(array $filters, $sort, $dir, $page)
    {
        list($where, $p) = $this->buildWhere($filters);
        $cols = 'o.*, c.nom AS client_nom, c.prenom AS client_prenom, c.deleted_at AS client_supprime, '
            . 'u.prenom AS employe_prenom, u.nom AS employe_nom, ' . self::TOTAL_SQL . ' AS total';
        $order = self::$sorts[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', o.id DESC';
        return Paginator::fetch($this->pdo, $cols, self::FROM . ' WHERE ' . $where, $p, $order, $page);
    }

    /**
     * Chiffre d'affaires de TOUTE la sélection filtrée (pas seulement de la page affichée).
     * Même définition que le tableau de bord : commandes validées + livrées.
     */
    public function revenue(array $filters)
    {
        list($where, $p) = $this->buildWhere($filters);
        $st = $this->pdo->prepare(
            'SELECT COALESCE(SUM(' . self::TOTAL_SQL . '), 0) ' . self::FROM
            . ' WHERE ' . $where . ' AND o.statut IN ' . self::CA_STATUTS
        );
        $st->execute($p);
        return (int)$st->fetchColumn();
    }

    /** Commandes d'un client pour sa fiche détail : UNE requête avec total calculé (pas de N+1). */
    public function forCustomer($customerId, $limit = 20)
    {
        $st = $this->pdo->prepare(
            'SELECT o.*, ' . self::TOTAL_SQL . ' AS total FROM orders o
             WHERE o.customer_id = ? AND o.deleted_at IS NULL ORDER BY o.created_at DESC, o.id DESC LIMIT ' . (int)$limit
        );
        $st->execute([(int)$customerId]);
        return $st->fetchAll();
    }

    /** Une commande avec client et employé, ou null. */
    public function find($id)
    {
        $st = $this->pdo->prepare(
            'SELECT o.*, c.nom AS client_nom, c.prenom AS client_prenom, c.telephone AS client_telephone,
                    c.deleted_at AS client_supprime,
                    u.prenom AS employe_prenom, u.nom AS employe_nom, ' . self::TOTAL_SQL . ' AS total
             FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id
             WHERE o.id = ? AND o.deleted_at IS NULL'
        );
        $st->execute([(int)$id]);
        return $st->fetch() ?: null;
    }

    /** Lignes d'une commande avec le nom du produit (JOIN : une seule requête). */
    public function lines($orderId)
    {
        $st = $this->pdo->prepare(
            'SELECT l.*, p.nom AS produit, (l.quantite * l.unit_price) AS sous_total
             FROM order_lines l JOIN products p ON p.id = l.product_id
             WHERE l.order_id = ? ORDER BY l.id'
        );
        $st->execute([(int)$orderId]);
        return $st->fetchAll();
    }

    public function updateStatut($id, $statut, $note)
    {
        $st = $this->pdo->prepare("UPDATE orders SET statut = ?, note = ?, updated_at = datetime('now') WHERE id = ?");
        $st->execute([$statut, $note !== '' ? $note : null, (int)$id]);
    }

    public function softDelete($id)
    {
        $st = $this->pdo->prepare("UPDATE orders SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $st->execute([(int)$id]);
    }
}
