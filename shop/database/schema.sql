-- ============================================================================
-- Schéma de la base SQLite de l'application Shop
-- Exécuté par `php database/init.php` (voir README).
-- Conventions :
--   * dates stockées en UTC (format 'YYYY-MM-DD HH:MM:SS'), converties à l'affichage ;
--   * montants en Ariary, entiers (pas de décimales -> pas d'erreurs d'arrondi) ;
--   * suppression LOGIQUE (colonne deleted_at) pour clients, produits et commandes
--     afin de ne jamais casser l'historique ; les liens sont en ON DELETE RESTRICT.
-- ============================================================================
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------- User
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT    NOT NULL CHECK (length(trim(nom))    >= 2),
    prenom        TEXT    NOT NULL CHECK (length(trim(prenom)) >= 2),
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    telephone     TEXT    NOT NULL,
    password_hash TEXT    NOT NULL,                       -- jamais le mot de passe en clair
    role          TEXT    NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    actif         INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ---------------------------------------------------------------- Customer
CREATE TABLE customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL CHECK (length(trim(nom)) >= 2),
    prenom     TEXT,
    email      TEXT,                                      -- optionnel, NULL si absent
    telephone  TEXT NOT NULL,
    adresse    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT,
    deleted_at TEXT                                       -- suppression logique
);
-- L'e-mail est unique parmi les clients non supprimés (un client supprimé libère son e-mail)
CREATE UNIQUE INDEX ux_customers_email
    ON customers (email COLLATE NOCASE)
    WHERE email IS NOT NULL AND deleted_at IS NULL;

-- ---------------------------------------------------------------- Category
CREATE TABLE categories (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE CHECK (length(trim(nom)) >= 2)
);

-- ---------------------------------------------------------------- Product
CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories (id) ON DELETE RESTRICT,
    nom         TEXT    NOT NULL CHECK (length(trim(nom)) >= 2),
    description TEXT,
    prix        INTEGER NOT NULL CHECK (prix >= 0),       -- prix unitaire actuel, en Ariary
    stock       INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT,
    deleted_at  TEXT
);
CREATE INDEX ix_products_category ON products (category_id);

-- ---------------------------------------------------------------- Order
-- (table nommée "orders" : "order" est un mot réservé en SQL)
CREATE TABLE orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers (id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES users (id)     ON DELETE RESTRICT,  -- employé qui a saisi
    statut      TEXT    NOT NULL DEFAULT 'draft'
                CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    note        TEXT,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT,
    deleted_at  TEXT
);
CREATE INDEX ix_orders_customer ON orders (customer_id);
CREATE INDEX ix_orders_user     ON orders (user_id);
CREATE INDEX ix_orders_created  ON orders (created_at);

-- ---------------------------------------------------------------- OrderLine
-- Le prix est COPIÉ dans la ligne (unit_price) : changer le prix du produit
-- plus tard ne modifie pas les commandes passées. Le total d'une commande n'est
-- pas stocké : il est toujours calculé (SUM) pour éviter toute incohérence.
CREATE TABLE order_lines (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id      INTEGER NOT NULL REFERENCES orders (id)   ON DELETE CASCADE,
    product_id    INTEGER NOT NULL REFERENCES products (id) ON DELETE RESTRICT,
    quantite      INTEGER NOT NULL CHECK (quantite > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
    UNIQUE (order_id, product_id)                           -- un produit une seule fois par commande
);
CREATE INDEX ix_lines_product ON order_lines (product_id);

-- ---------------------------------------------------------------- Limitation des tentatives de connexion
CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL COLLATE NOCASE,
    ip         TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX ix_attempts_email ON login_attempts (email, created_at);
CREATE INDEX ix_attempts_ip    ON login_attempts (ip, created_at);
