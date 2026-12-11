# Shop — gestion de commandes (FlightPHP + SQLite)

Application web de gestion d'un shop : clients, produits, catégories, commandes, tableau de bord.
Stack : **FlightPHP 3** (MVC), **PDO SQLite**, Bootstrap 5 (local), JavaScript sans framework.

## Installation

Prérequis : PHP ≥ 7.4 (testé en 8.3) avec l'extension `pdo_sqlite` (`php -m | grep sqlite`).

```bash
# 1. Dépendances (le dossier vendor/ est fourni dans l'archive ; sinon :)
composer install

# 2. Créer la base SQLite à partir de database/schema.sql + database/seed.sql
php database/init.php          # avec données de démonstration
php database/init.php --vide   # base vide (schéma seulement)

# 3. Lancer
php -S localhost:8000 -t public
# puis ouvrir http://localhost:8000
```

Avec XAMPP : copier le projet dans `htdocs/shop` et ouvrir `http://localhost/shop/public`.

## Comptes de démonstration (mot de passe : `Shop#2026`)

| E-mail | Rôle |
|---|---|
| admin@shop.test | Administrateur |
| gestionnaire@shop.test | Gestionnaire |
| employe@shop.test | Utilisateur |
| employe2@shop.test | Utilisateur |

## Tests

```bash
php -S 127.0.0.1:8080 -t public &
bash tests/scenario.sh        # 99 vérifications (droits, validation, stock, totaux…)
```

`SHOP_DEBUG=1` affiche les erreurs techniques (développement uniquement). Les erreurs sont toujours écrites dans `storage/logs/app.log`.

## Organisation

```
app/controllers   un contrôleur par entité (reçoit la requête, appelle, rend la vue)
app/services      règles métier (Auth, Validator, OrderService, Csrf…)
app/repositories  toutes les requêtes SQL (PDO, requêtes préparées)
app/views         pages PHP (échappement avec e())
app/config        configuration et table des permissions
database/         schema.sql, seed.sql, init.php
docs/             modèle de données, maquettes, charte, note de recherche, règles de travail
public/           point d'entrée (index.php), CSS, JS, images
tests/            scénario de tests curl
```

Règles métier principales : voir `docs/modele-donnees.png` et `docs/charte-graphique.md`.
