<?php
/**
 * Accès aux clients. La suppression est LOGIQUE (deleted_at) : l'historique des commandes reste intact.
 */
class CustomerRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Colonnes de tri autorisées (liste blanche) -> expression SQL. */
    public static $sorts = [
        'nom'          => 'c.nom COLLATE NOCASE',
        'telephone'    => 'c.telephone',
        'email'        => 'c.email COLLATE NOCASE',
        'nb_commandes' => 'nb_commandes',
        'created_at'   => 'c.created_at',
    ];

    /**
     * Liste paginée avec recherche, filtre et tri, le tout fait par SQL (rien n'est trié en PHP).
     * Le nombre de commandes est calculé dans la même requête (pas de requête par ligne : pas de N+1).
     */
    public function paginate($q, $filtre, $sort, $dir, $page)
    {
        $where = ['c.deleted_at IS NULL'];
        $p = [];

        if ($q !== '') {
            $where[] = "(c.nom LIKE :q ESCAPE '\\' OR c.prenom LIKE :q ESCAPE '\\' "
                . "OR c.email LIKE :q ESCAPE '\\' OR c.telephone LIKE :q ESCAPE '\\')";
            $p[':q'] = Paginator::like($q);
        }
        $sousRequete = 'SELECT 1 FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL';
        if ($filtre === 'avec') {
            $where[] = "EXISTS ($sousRequete)";
        } elseif ($filtre === 'sans') {
            $where[] = "NOT EXISTS ($sousRequete)";
        }

        $cols = 'c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id AND o.deleted_at IS NULL) AS nb_commandes';
        $from = 'FROM customers c WHERE ' . implode(' AND ', $where);
        $order = self::$sorts[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', c.id DESC';

        return Paginator::fetch($this->pdo, $cols, $from, $p, $order, $page);
    }

    /** Un client non supprimé, ou null (=> page 404). */
    public function find($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
        $st->execute([(int)$id]);
        return $st->fetch() ?: null;
    }

    /** Tous les clients actifs (liste déroulante du formulaire de commande). */
    public function allActive()
    {
        return $this->pdo->query(
            'SELECT id, nom, prenom FROM customers WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE, prenom'
        )->fetchAll();
    }

    public function emailExists($email, $exceptId = 0)
    {
        $st = $this->pdo->prepare(
            'SELECT 1 FROM customers WHERE email = ? COLLATE NOCASE AND deleted_at IS NULL AND id <> ? LIMIT 1'
        );
        $st->execute([(string)$email, (int)$exceptId]);
        return (bool)$st->fetchColumn();
    }

    public function create(array $v)
    {
        $st = $this->pdo->prepare(
            'INSERT INTO customers (nom, prenom, email, telephone, adresse) VALUES (?,?,?,?,?)'
        );
        $st->execute([
            $v['nom'], $v['prenom'] !== '' ? $v['prenom'] : null, $v['email'] !== '' ? $v['email'] : null,
            $v['telephone'], $v['adresse'] !== '' ? $v['adresse'] : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, array $v)
    {
        $st = $this->pdo->prepare(
            "UPDATE customers SET nom=?, prenom=?, email=?, telephone=?, adresse=?, updated_at=datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([
            $v['nom'], $v['prenom'] !== '' ? $v['prenom'] : null, $v['email'] !== '' ? $v['email'] : null,
            $v['telephone'], $v['adresse'] !== '' ? $v['adresse'] : null, (int)$id,
        ]);
    }

    /** Suppression logique : la ligne reste en base, marquée avec la date de suppression. */
    public function softDelete($id)
    {
        $st = $this->pdo->prepare("UPDATE customers SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $st->execute([(int)$id]);
    }

    public function countOrders($id)
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL');
        $st->execute([(int)$id]);
        return (int)$st->fetchColumn();
    }
}
