<?php
/**
 * Accès aux catégories. Une catégorie est supprimée DÉFINITIVEMENT, mais seulement si plus
 * aucun produit n'y est rattaché (sinon la clé étrangère RESTRICT la protège de toute façon).
 */
class CategoryRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Toutes les catégories avec leur nombre de produits actifs (une seule requête). */
    public function allWithCount()
    {
        return $this->pdo->query(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS nb_produits
             FROM categories c ORDER BY c.nom COLLATE NOCASE'
        )->fetchAll();
    }

    public function all()
    {
        return $this->pdo->query('SELECT * FROM categories ORDER BY nom COLLATE NOCASE')->fetchAll();
    }

    public function find($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $st->execute([(int)$id]);
        return $st->fetch() ?: null;
    }

    public function nameExists($nom, $exceptId = 0)
    {
        $st = $this->pdo->prepare('SELECT 1 FROM categories WHERE nom = ? COLLATE NOCASE AND id <> ? LIMIT 1');
        $st->execute([$nom, (int)$exceptId]);
        return (bool)$st->fetchColumn();
    }

    public function create($nom)
    {
        $st = $this->pdo->prepare('INSERT INTO categories (nom) VALUES (?)');
        $st->execute([$nom]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, $nom)
    {
        $st = $this->pdo->prepare('UPDATE categories SET nom = ? WHERE id = ?');
        $st->execute([$nom, (int)$id]);
    }

    /** Nombre de produits rattachés, y compris les produits archivés (supprimés logiquement). */
    public function countProducts($id)
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $st->execute([(int)$id]);
        return (int)$st->fetchColumn();
    }

    public function delete($id)
    {
        $st = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
        $st->execute([(int)$id]);
    }
}
