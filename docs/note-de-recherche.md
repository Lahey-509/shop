# Note de recherche

Légende : ✔ source lue en entier · ⏳ source trouvée mais **à relire** avant la remise. Les réponses sont à reformuler par le binôme.

## Authentification et autorisation

| Piste | Réponse | Source |
|---|---|---|
| Stocker les mots de passe | Jamais en clair : `password_hash()` (sel intégré) et `password_verify()`. Nous utilisons `PASSWORD_DEFAULT` (bcrypt, limite 72 octets). L'OWASP recommande plutôt Argon2id : point à discuter avec l'enseignant. | ✔ OWASP Password Storage Cheat Sheet ; ✔ manuel PHP `password_hash` |
| Règles de mot de passe | Longueur minimale plutôt que règles de composition : 8 caractères minimum, pas de règle imposée de symboles. | ✔ NIST SP 800-63B |
| Autorisation | Vérifier le droit côté serveur sur chaque action (table `permissions.php` + `Auth::authorize`), refuser par défaut, ne pas se fier au menu masqué ; vérifier aussi la propriété (une commande appartient à un utilisateur). | ✔ OWASP Authorization Cheat Sheet |
| CSRF | Jeton aléatoire dans chaque formulaire POST, vérifié côté serveur ; cookie `SameSite=Lax`. | ✔ OWASP CSRF Prevention Cheat Sheet |
| Sessions | Régénérer l'identifiant à la connexion, cookie `httponly`. | ⏳ OWASP Session Management Cheat Sheet |

## Interface

| Piste | Réponse | Source |
|---|---|---|
| Navigation | Menu stable, fil d'Ariane sur détail/formulaire, retour arrière sans perte (les filtres sont dans l'URL). | ⏳ NN/g, 10 heuristiques de l'utilisabilité |
| Liste | Pagination côté serveur (`LIMIT/OFFSET`), tri sur colonnes autorisées uniquement, message « aucun résultat ». Mesuré : 100 000 commandes affichées en ≈ 0,2 s. | mesure du binôme ; pas de source (à compléter) |
| Détail et 404 | Un identifiant inexistant renvoie une vraie page 404 (statut HTTP 404). | ⏳ MDN, statut 404 |
| Formulaire | Validation côté serveur obligatoire, côté client pour le confort ; erreur près du champ, saisie conservée. | ⏳ MDN, validation des formulaires |
| Suppression | Suppression logique (`deleted_at`) pour garder l'historique, suppression définitive réservée à l'administrateur ; clés étrangères en `RESTRICT`. | ⏳ SQLite foreign keys ; ⏳ thoughtbot « hard truth about soft deletion » ; ⏳ InfoQ « Do Not Delete Data » |
| Tableau de bord | Courbe pour une évolution dans le temps ; mêmes définitions de totaux que les listes (une seule expression SQL). | ⏳ Observable, « bars vs lines time series » |
| Retour utilisateur | Message de succès/erreur après chaque action, avec texte + icône. | ⏳ NN/g, 10 heuristiques |
| Requêtes SQL | Éviter le problème N+1 : jointures et sous-requêtes plutôt qu'une requête par ligne. | ⏳ vladmihalcea.com, N+1 |

## Design

| Piste | Réponse | Source |
|---|---|---|
| Contraste | Texte ≥ 4,5:1 (grand texte 3:1), mesuré avec la formule WCAG (voir `charte-graphique.md`). | ✔ WCAG, contrast-minimum |
| Taille des cibles | Boutons ≥ 44 px de haut (minimum AA : 24 px). | ✔ WCAG 2.2, target-size |
| Test utilisateur | Environ 5 personnes révèlent l'essentiel des problèmes. | ✔ NN/g, « Why you only need to test with 5 users » |
| Personas, design system, outils de maquette | À rédiger par le binôme. | ⏳ userinterviews / smaply ; ⏳ Penpot |
| Routage Flight | Routes `GET/POST` avec paramètres `@id`. | ⏳ docs.flightphp.com/learn/routing |
| Double envoi | Jeton à usage unique (`FormGuard`) + bouton désactivé. | pas de source (à compléter) |
