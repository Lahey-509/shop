# Découpage conseillé des commits (un par étape)

Le projet est livré fini ; pour garder un historique lisible, recréez-le par étapes. Les membres M1 / M2 alternent.

| # | Contenu à committer | Message | Qui |
|---|---|---|---|
| 1 | `.gitignore`, `composer.json`, `README` minimal, `docs/REGLES_TRAVAIL.md` | `chore: organisation du dépôt` | M1 |
| 2 | `public/index.php`, `public/.htaccess`, `app/bootstrap.php`, `app/config/`, route « Hello » | `feat: premier hello avec Flight` | M2 |
| 3 | `database/schema.sql`, `seed.sql`, `init.php`, `docs/modele-donnees.*` | `feat: schéma SQLite et données de démo` | M1 |
| 4 | layout, `app.css`, helpers, services Flash/Http/Paginator/Validator, vues d'erreur | `feat: socle MVC, layout et erreurs` | M2 |
| 5 | Customer (repository, controller, vues clients) | `feat: clients de bout en bout` | M1 |
| 6 | Auth, Csrf, permissions, vues auth | `feat: authentification et rôles` | M2 |
| 7 | `docs/maquettes/`, `docs/charte-graphique.md`, `public/img/logo.svg` | `docs: maquettes et charte` | M1 |
| 8 | Catégories et produits | `feat: produits et catégories` | M2 |
| 9 | Commandes, lignes, OrderService | `feat: commandes et lignes` | M1 |
| 10 | Tri / recherche / filtres, `app.js` | `feat: tri, recherche et filtres` | M2 |
| 11 | Validation AJAX, FormGuard | `feat: formulaires complets` | M1 |
| 12 | Corbeille, suppression définitive | `feat: suppression logique et définitive` | M2 |
| 13 | Tableau de bord | `feat: tableau de bord` | M1 |
| 14 | Profil, gestion des comptes | `feat: profil et comptes` | M2 |
| 15 | `tests/scenario.sh`, README final, note de recherche | `test: scénario et documentation` | les deux |

Astuce : `git add -p` ou `git add <fichiers>` par étape, puis `git commit` ; les fichiers d'une étape peuvent dépendre d'une étape suivante, c'est normal pour un historique reconstitué.
