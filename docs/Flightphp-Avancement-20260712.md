# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | autre : shop (boutique : clients, produits, commandes) |
| Nom du projet | Shop |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours | … |
| 2 | Environnement installé | Terminé | 2026-12-08 |
| 3 | Premier « Hello » avec Flight | Terminé | 2026-12-08 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-11 |
| 5 | Modèle de données et base SQLite | Terminé | 2026-12-08 |
| 6 | Première entité de bout en bout (clients) | Terminé | 2026-12-09 |
| 7 | Authentification et rôles | Terminé | 2026-12-09 |
| 8 | Maquettes et retours visuels | Terminé | 2026-12-11 |
| 9 | Jalon de fin de séance | En cours | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [ ] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** règles dans `docs/REGLES_TRAVAIL.md` ; code sur GitHub, fichiers Markdown sur GitLab ; … (à compléter par le binôme)

**Difficultés rencontrées :** … (le dépôt reste à créer et à partager)

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : 2.8.12)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** le projet est écrit compatible PHP ≥ 7.4 pour tolérer des versions différentes entre les deux postes. Le dossier `vendor/` est fourni dans l'archive (au cas où Composer ne peut pas télécharger).

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête (ex. `GET /clients`) ; `public/index.php` (seul point d'entrée) charge `app/bootstrap.php` qui déclare les routes de `app/routes.php`. Flight associe l'URL à une méthode de contrôleur, qui appelle un repository (SQL via PDO), puis rend une vue PHP dans le layout. La réponse HTML revient au navigateur. (À reformuler avec vos mots.)

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire / se connecter | oui | – | – | – |
| Voir clients, produits, catégories | non | oui | oui | oui |
| Créer / modifier un client | non | oui | oui | oui |
| Supprimer un client (logique) | non | non | oui | oui |
| Créer / modifier produits et catégories | non | non | oui | oui |
| Créer une commande, modifier les siennes | non | oui | oui | oui |
| Voir / modifier toutes les commandes | non | non | oui | oui |
| Annuler une commande | non | non | oui | oui |
| Tableau de bord | non | oui | oui | oui |
| Gérer les comptes et les rôles | non | non | non | oui |
| Corbeille, suppression définitive | non | non | non | oui |

(Source de vérité : `app/config/permissions.php`.)

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Stockage des mots de passe | `password_hash` / `password_verify`, sel intégré, jamais de mot de passe en clair ; bcrypt (défaut PHP) utilisé, Argon2id recommandé par l'OWASP | OWASP Password Storage ; manuel PHP `password_hash` |
| Règles de mot de passe | longueur minimale (8) plutôt que règles de composition | NIST SP 800-63B |
| Autorisation | contrôle côté serveur à chaque action, refus par défaut | OWASP Authorization Cheat Sheet |
| CSRF | jeton dans chaque formulaire POST, vérifié côté serveur | OWASP CSRF Cheat Sheet |

Détail complet : `docs/note-de-recherche.md` (certaines sources sont marquées « à relire »).

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

`users`, `customers`, `categories`, `products`, `orders`, `order_lines` (+ `login_attempts`). Clés étrangères activées (`PRAGMA foreign_keys=ON`), `ON DELETE RESTRICT` sauf lignes de commande (cascade). Suppression logique (`deleted_at`) sur clients, produits, commandes. E-mail client unique parmi les non supprimés (index partiel). Montants en Ariary entiers ; total de commande jamais stocké. Dates en UTC, affichées en heure locale. Schéma : `docs/modele-donnees.png`.

**Difficultés rencontrées :** … (à compléter)

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 2026-12-09 | … |
| Pagination | [x] | 2026-12-09 | … |
| Détail | [x] | 2026-12-09 | … |
| Page 404 pour un identifiant inexistant | [x] | 2026-12-09 | … |
| Formulaire de création avec validation côté serveur | [x] | 2026-12-09 | … |
| Modification | [x] | 2026-12-09 | … |
| Suppression avec confirmation | [x] | 2026-12-09 | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

MVC : contrôleur mince, SQL uniquement dans les repositories (requêtes préparées), règles de validation centralisées dans `Validator` (utilisées aussi par la validation AJAX). Erreurs techniques journalisées dans `storage/logs/app.log`, jamais affichées. Pagination côté serveur (`LIMIT/OFFSET`).

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 2026-12-09 | … |
| Connexion avec mot de passe haché | [x] | 2026-12-09 | … |
| Déconnexion | [x] | 2026-12-09 | … |
| Protection des pages selon le rôle | [x] | 2026-12-09 | … |
| Contrôle des droits sur chaque route | [x] | 2026-12-09 | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

`tests/scenario.sh` (99 vérifications, toutes réussies le 2026-12-11) : un visiteur est redirigé vers la connexion ; un utilisateur reçoit 403 sur les actions interdites et sur la commande d'un autre ; un identifiant inexistant donne 404 ; un POST sans jeton CSRF donne 403 ; le champ « rôle » envoyé à l'inscription est ignoré ; le compte est verrouillé après 5 échecs de connexion.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** vert profond `#0B5D57`, accent `#9A4A00`, police système, Bootstrap 5 en local, trois niveaux de boutons, contrastes ≥ 4,5:1. Maquettes : `docs/maquettes/` ; charte : `docs/charte-graphique.md`.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** mot de passe en bcrypt (`PASSWORD_DEFAULT`) alors que l'OWASP recommande Argon2id.
