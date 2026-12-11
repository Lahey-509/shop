<?php
/**
 * Logique métier des commandes : création avec contrôle du stock, modification des lignes,
 * changements de statut. Les écritures multiples se font dans une TRANSACTION :
 * tout réussit ou rien n'est enregistré.
 *
 * Statuts : draft (brouillon) -> validated (validée) -> delivered (livrée) ; cancelled (annulée).
 * Le stock est réservé dès l'enregistrement de la commande et remis en stock si elle est annulée.
 */
class OrderService
{
    /** Transitions autorisées. « delivered » et « cancelled » sont des états finaux. */
    public static $transitions = [
        'draft'     => ['validated', 'cancelled'],
        'validated' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Valide les données du formulaire de commande.
     * @return array [errors, customerId, lignes normalisées [product_id => quantite]]
     */
    public function validate(array $in, $checkCustomer = true)
    {
        $errors = [];

        $customerId = ctype_digit((string)($in['customer_id'] ?? '')) ? (int)$in['customer_id'] : 0;
        if ($checkCustomer && ($customerId === 0 || !(new CustomerRepository($this->pdo))->find($customerId))) {
            $errors['customer_id'] = 'Choisissez un client dans la liste.';
        }

        // Les lignes arrivent en deux tableaux parallèles : product_id[] et quantite[]
        $pids = is_array($in['product_id'] ?? null) ? array_values($in['product_id']) : [];
        $qtys = is_array($in['quantite'] ?? null) ? array_values($in['quantite']) : [];
        $lignes = [];
        $repo = new ProductRepository($this->pdo);

        foreach ($pids as $i => $pid) {
            $pid = is_string($pid) ? trim($pid) : '';
            $q = is_string($qtys[$i] ?? null) ? trim($qtys[$i]) : '';
            if ($pid === '' && $q === '') {
                continue;   // ligne vide ignorée
            }
            if (!ctype_digit($pid) || !$repo->find((int)$pid)) {
                $errors['lignes'] = 'Une des lignes contient un produit invalide.';
                continue;
            }
            if (!ctype_digit($q) || (int)$q < 1 || (int)$q > 10000) {
                $errors['lignes'] = 'Chaque quantité doit être un entier entre 1 et 10 000.';
                continue;
            }
            // Un même produit saisi deux fois : on additionne les quantités
            $lignes[(int)$pid] = ($lignes[(int)$pid] ?? 0) + (int)$q;
        }

        if (empty($lignes) && !isset($errors['lignes'])) {
            $errors['lignes'] = 'Ajoutez au moins un produit à la commande.';
        }
        return [$errors, $customerId, $lignes];
    }

    /**
     * Insère les lignes et décrémente le stock (dans une transaction déjà ouverte).
     * $anciensPrix : prix déjà figés pour ce produit dans la commande (conservés lors d'une modification).
     * @throws RuntimeException si le stock est insuffisant
     */
    private function applyLines($orderId, array $lignes, array $anciensPrix = [])
    {
        $getP = $this->pdo->prepare('SELECT nom, prix, stock FROM products WHERE id = ? AND deleted_at IS NULL');
        $insL = $this->pdo->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantite, unit_price) VALUES (?,?,?,?)'
        );
        $upd = $this->pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

        foreach ($lignes as $pid => $qte) {
            $getP->execute([$pid]);
            $p = $getP->fetch();
            if (!$p) {
                throw new RuntimeException('Un produit de la commande n\'existe plus.');
            }
            $upd->execute([$qte, $pid, $qte]);
            if ($upd->rowCount() === 0) {
                throw new RuntimeException('Stock insuffisant pour « ' . $p['nom'] . ' » (disponible : ' . $p['stock'] . ').');
            }
            // unit_price : le prix du moment est COPIÉ dans la ligne (ou le prix déjà figé s'il existait)
            $insL->execute([$orderId, $pid, $qte, $anciensPrix[$pid] ?? $p['prix']]);
        }
    }

    /** Enregistre une nouvelle commande (statut « draft ») et réserve le stock. @return int id */
    public function create($customerId, $userId, array $lignes, $note = '')
    {
        $this->pdo->exec('BEGIN IMMEDIATE');   // verrouille l'écriture : pas de stock « vendu deux fois »
        try {
            $st = $this->pdo->prepare('INSERT INTO orders (customer_id, user_id, note) VALUES (?,?,?)');
            $st->execute([$customerId, $userId, $note !== '' ? $note : null]);
            $orderId = (int)$this->pdo->lastInsertId();
            $this->applyLines($orderId, $lignes);
            $this->pdo->exec('COMMIT');
            return $orderId;
        } catch (Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /** Changement de statut autorisé ? */
    public function canTransition($from, $to)
    {
        return $from === $to || in_array($to, self::$transitions[$from] ?? [], true);
    }

    /** Remet en stock les quantités d'une commande. */
    public function restoreStock($orderId)
    {
        $this->pdo->prepare(
            'UPDATE products SET stock = stock + (SELECT l.quantite FROM order_lines l WHERE l.order_id = ? AND l.product_id = products.id)
             WHERE id IN (SELECT product_id FROM order_lines WHERE order_id = ?)'
        )->execute([$orderId, $orderId]);
    }

    /** Re-réserve le stock d'une commande restaurée depuis la corbeille. @throws RuntimeException si insuffisant */
    public function reserveStock($orderId)
    {
        $lignes = (new OrderRepository($this->pdo))->lines($orderId);
        $upd = $this->pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($lignes as $l) {
            $upd->execute([$l['quantite'], $l['product_id'], $l['quantite']]);
            if ($upd->rowCount() === 0) {
                throw new RuntimeException('Stock insuffisant pour « ' . $l['produit'] . ' » : impossible de restaurer la commande.');
            }
        }
    }

    /**
     * Modifie une commande : statut, note et (si $lignes n'est pas null) les lignes.
     * Remplacer les lignes = remettre l'ancien stock, effacer les anciennes lignes, enregistrer les nouvelles.
     * Annuler remet les produits en stock. Le total n'est pas stocké : il se recalcule tout seul.
     */
    public function update(array $order, $newStatut, $note, array $lignes = null)
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $repo = new OrderRepository($this->pdo);

            if ($newStatut === 'cancelled' && $order['statut'] !== 'cancelled') {
                $this->restoreStock($order['id']);
            } elseif ($lignes !== null && $order['statut'] === 'draft') {
                // Prix déjà copiés : conservés pour les produits qui restent dans la commande
                $anciens = [];
                foreach ($repo->lines($order['id']) as $l) {
                    $anciens[(int)$l['product_id']] = (int)$l['unit_price'];
                }
                $this->restoreStock($order['id']);
                $this->pdo->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$order['id']]);
                $this->applyLines($order['id'], $lignes, $anciens);
            }
            $repo->updateStatut($order['id'], $newStatut, $note);
            $this->pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    /** Suppression logique. Le stock est remis si la commande n'était ni livrée ni déjà annulée. */
    public function delete(array $order)
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            if (in_array($order['statut'], ['draft', 'validated'], true)) {
                $this->restoreStock($order['id']);
            }
            (new OrderRepository($this->pdo))->softDelete($order['id']);
            $this->pdo->exec('COMMIT');
        } catch (Throwable $e) {
            $this->pdo->exec('ROLLBACK');
            throw $e;
        }
    }
}
