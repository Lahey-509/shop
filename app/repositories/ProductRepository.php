<?php
/**
 * Accès aux produits. Suppression LOGIQUE : les anciennes commandes gardent leurs lignes.
 */
class ProductRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static $sorts = [
        'nom'        => 'p.nom COLLATE NOCASE',
        'categorie'  => 'c.nom COLLATE NOCASE',
        'prix'       => 'p.prix',
        'stock'      => 'p.stock',
        'created_at' => 'p.created_at',
    ];

    /** Liste paginée : recherche par nom, filtre par catégorie et par niveau de stock, tri. */
    public function paginate($q, $categoryId, $stockFiltre, $sort, $dir, $page)
    {
        $where = ['p.deleted_at IS NULL'];
        $p = [];

        if ($q !== '') {
            $where[] = "(p.nom LIKE :q ESCAPE '\\' OR p.description LIKE :q ESCAPE '\\')";
            $p[':q'] = Paginator::like($q);
        }
        if ($categoryId > 0) {
            $where[] = 'p.category_id = :cat';
            $p[':cat'] = $categoryId;
        }
        $seuil = (int)config('stock_faible', 5);
        if ($stockFiltre === 'rupture') {
            $where[] = 'p.stock = 0';
        } elseif ($stockFiltre === 'faible') {
            $where[] = 'p.stock > 0 AND p.stock <= ' . $seuil;   // $seuil est un entier issu de la config
        } elseif ($stockFiltre === 'ok') {
            $where[] = 'p.stock > ' . $seuil;
        }

        // JOIN : le nom de la catégorie arrive dans la même requête (pas de N+1)
        $from = 'FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);
        $order = self::$sorts[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', p.id DESC';

        return Paginator::fetch($this->pdo, 'p.*, c.nom AS categorie', $from, $p, $order, $page);
    }

    public function find($id)
    {
        $st = $this->pdo->prepare(
            'SELECT p.*, c.nom AS categorie FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL'
        );
        $st->execute([(int)$id]);
        return $st->fetch() ?: null;
    }

    /** Produits vendables (non supprimés), pour le formulaire de commande. */
    public function allActive()
    {
        return $this->pdo->query(
            'SELECT p.id, p.nom, p.prix, p.stock, c.nom AS categorie
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL ORDER BY c.nom COLLATE NOCASE, p.nom COLLATE NOCASE'
        )->fetchAll();
    }

    public function create(array $v)
    {
        $st = $this->pdo->prepare(
            'INSERT INTO products (category_id, nom, description, prix, stock) VALUES (?,?,?,?,?)'
        );
        $st->execute([
            (int)$v['category_id'], $v['nom'], $v['description'] !== '' ? $v['description'] : null,
            (int)$v['prix'], (int)$v['stock'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, array $v)
    {
        $st = $this->pdo->prepare(
            "UPDATE products SET category_id=?, nom=?, description=?, prix=?, stock=?, updated_at=datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $st->execute([
            (int)$v['category_id'], $v['nom'], $v['description'] !== '' ? $v['description'] : null,
            (int)$v['prix'], (int)$v['stock'], (int)$id,
        ]);
    }

    public function softDelete($id)
    {
        $st = $this->pdo->prepare("UPDATE products SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL");
        $st->execute([(int)$id]);
    }
}
