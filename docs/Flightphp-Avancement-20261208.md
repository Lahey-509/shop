# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (user git) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | autre : shop |
| Nom du projet | Shop |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** mot de passe haché en bcrypt (`PASSWORD_DEFAULT`), Argon2id recommandé par l'OWASP : à discuter.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-10 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-10 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-10 |
| 4 | Formulaires complets | Terminé | 2026-12-10 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-10 |
| 6 | Tableau de bord | Terminé | 2026-12-10 |
| 7 | Profil et paramètres | Terminé | 2026-12-10 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-11 |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-10 | … |
| Liste des produits avec leur catégorie | [x] | 2026-12-10 | … |
| Détail d'un produit | [x] | 2026-12-10 | … |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-10 | … |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-10 | … |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`products.category_id` référence `categories(id)` en `ON DELETE RESTRICT` : on ne supprime pas une catégorie qui contient des produits. Prix en Ariary entier (pas de flottant, pas d'erreur d'arrondi) avec `CHECK (prix >= 0)`, stock avec `CHECK (stock >= 0)` : le stock ne devient jamais négatif. (Le détail d'un produit s'affiche dans le formulaire de modification et dans les listes ; il n'y a pas de page de détail séparée. Cocher/ajuster selon la lecture du cahier.)

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-10 | … |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-10 | … |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-10 | … |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-10 | … |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-10 | … |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-10 | … |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-10 | … |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-10 | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total n'est jamais stocké : il est calculé à chaque lecture par `SUM(quantite * unit_price)` sur les lignes, donc il est toujours juste après une modification. Le prix est copié dans `unit_price` pour que les anciennes commandes gardent le prix de l'époque si le prix du produit change plus tard. (À reformuler avec vos mots.)

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

`tests/scenario.sh` : l'utilisateur 2 qui ouvre ou modifie la commande de l'utilisateur 1 reçoit **403** ; un utilisateur qui tente d'annuler une commande reçoit 403 ; le gestionnaire peut annuler et le stock est restitué. 99/99 vérifications réussies.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-10 | … |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-10 | … |
| Filtres (statut, date, catégorie) | [x] | 2026-12-10 | … |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-10 | … |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-10 | … |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie les filtres en `GET` (ex. `/commandes?statut=validated&q=dupont&sort=total`) ; le contrôleur lit ces paramètres, les vérifie (liste blanche de colonnes et de statuts) et les passe à `OrderRepository`, qui construit la clause `WHERE` avec des paramètres liés (`:statut`, `LIKE … ESCAPE`) puis `ORDER BY` / `LIMIT`. Comme tout est dans l'URL, le lien peut être partagé et le retour arrière fonctionne. (À reformuler avec vos mots.)

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 20 023 clients, ≈ 100 000 commandes, ≈ 200 000 lignes : chaque liste (avec filtre, tri, page éloignée) et le tableau de bord répondent en ≤ 0,2 s environ (une mesure sur le conteneur de développement).

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | nom et prénom 2 à 100 caractères ; e-mail valide et unique ; mot de passe 8 à 72 caractères + confirmation identique ; rôle ignoré | « Le nom doit contenir au moins 2 caractères. » · « L'e-mail n'est pas valide (exemple : nom@domaine.com). » · « Cet e-mail est déjà utilisé. » |
| Connexion | e-mail et mot de passe requis ; verrouillage après 5 échecs / 15 min | message générique : « E-mail ou mot de passe incorrect. » (ne dit pas lequel) |
| Client | nom 2 à 100 ; prénom ≤ 100 ; téléphone obligatoire, chiffres seulement, 8 à 15 ; e-mail valide et unique (parmi les clients non supprimés) ; adresse ≤ 255 | « Le téléphone doit contenir entre 8 et 15 chiffres. » · « Un autre client utilise déjà cet e-mail. » |
| Catégorie | nom obligatoire, ≤ 60, unique | « Le nom est trop long (60 caractères maximum). » |
| Produit | nom 2 à 150 ; catégorie existante ; prix entier ≥ 0 ; stock entier ≥ 0 ; description ≤ 500 | « Le prix doit être un nombre entier positif (en Ariary). » · « Choisissez une catégorie dans la liste. » |
| Commande | client existant ; au moins une ligne ; produits existants ; quantité entière ≥ 1 ; stock suffisant | message près de la ligne concernée (stock insuffisant, quantité invalide) |
| Profil | nom et prénom comme à l'inscription ; e-mail valide et unique, mot de passe actuel requis pour changer d'e-mail ; rôle jamais accepté | « Le mot de passe actuel est incorrect. » |
| Changement de mot de passe | ancien mot de passe correct ; nouveau 8 à 72 caractères + confirmation | « Le mot de passe est trop long (72 caractères maximum). » |

Double envoi : jeton à usage unique (`FormGuard`) + bouton désactivé au clic ; rejouer le même POST ne crée pas de doublon (testé).

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Clients, produits et commandes ont `deleted_at`. La suppression définitive (corbeille, administrateur seulement) est **bloquée** si des données y sont liées : un client avec des commandes, ou un produit présent dans des lignes de commande, ne peut pas être purgé (clés étrangères `RESTRICT`), pour ne pas casser l'historique des ventes. La purge d'une commande supprime ses lignes (cascade), car une ligne n'a pas de sens sans sa commande. Supprimer ou annuler une commande brouillon/validée restitue le stock.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-10 | … |
| Chiffre d'affaires | [x] | 2026-12-10 | … |
| Commandes en attente | [x] | 2026-12-10 | … |
| Choix de la période | [x] | 2026-12-10 | … |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-10 | … |
| Totaux identiques à ceux des listes | [x] | 2026-12-10 | … |

**Type de graphique choisi et justification :** courbe (SVG) : la donnée est une évolution dans le temps, la courbe montre la tendance jour après jour. Définitions affichées sur la page : CA = commandes validées + livrées ; en attente = brouillons + validées.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM((SELECT COALESCE(SUM(l.quantite * l.unit_price), 0)
                     FROM order_lines l WHERE l.order_id = o.id)), 0) AS ca,
       COUNT(*) AS nb
FROM orders o
WHERE o.deleted_at IS NULL
  AND o.statut IN ('validated', 'delivered')
  AND o.created_at >= :since;   -- minuit local il y a (N-1) jours, converti en UTC
```

Cohérence vérifiée : la liste des commandes affiche « CA de la sélection » avec la même expression ; le test `scenario.sh` compare ce chiffre au tableau de bord sur 30 jours (identiques).

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** requête POST du profil avec un champ supplémentaire `role=administrateur` : la réponse est un succès mais le rôle en base reste inchangé (le contrôleur ne lit pas ce champ ; le rôle vient toujours de la base). Vérifié dans `tests/scenario.sh`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** après chaque POST réussi, redirection vers une page GET (le rafraîchissement ne rejoue pas l'action, testé par rejeu sans doublon) ; filtres dans l'URL. Test manuel du bouton « retour » sur les écrans : … (à faire par le binôme dans le navigateur).

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 13,59:1 texte/fond ; le plus faible 5,95:1, texte discret ; seuil 4,5:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

… (à faire : test avec une personne extérieure ; l'affichage mobile a été contrôlé en simulation iPhone 12)

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

(La note de recherche contient des sources marquées « à relire » : à vérifier avant la remise.)

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

(Chaque point est couvert par `tests/scenario.sh`, mais la case se coche après une démonstration faite par vous dans le navigateur.)

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Toutes (1 à 10) | Claude (Claude Code) | Concevoir et générer l'application Shop (FlightPHP, SQLite) à partir du cahier des charges et des deux fichiers de suivi | `php -l` sur tous les fichiers ; `tests/scenario.sh` (99/99) ; test sur ≈ 100 000 commandes ; captures bureau et mobile ; contrastes calculés | … (à compléter par le binôme : ce que vous avez relu, changé, compris) |
| 2, 3 | Claude | Dépendance Flight : le squelette demandait `flight/flight ^2.0` | Installation impossible à vérifier ; version 3.19.5 de `flightphp/core` installée et testée | `composer.json` utilise `flightphp/core ^3.0` |
| 4, 8 | Claude | Rédaction de la note de recherche et de la charte | Certaines sources lues, d'autres marquées « à relire » | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le premier jet des redirections de Flight ne s'arrêtait pas après `redirect()` (le code continuait à s'exécuter) et dupliquait le chemin de base de l'application. Repéré par les tests `curl` du scénario (statuts inattendus), corrigé en arrêtant le script après la redirection et en retirant le chemin dupliqué. Autre cas : la route de la corbeille avec `@type:(clients|produits|commandes)` renvoyait 404 ; corrigée par `@type:[a-z]+` avec liste blanche dans le contrôleur.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

… (à écrire vous-mêmes, par exemple : pourquoi le total d'une commande est calculé et non stocké, ou la protection CSRF)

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
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** Argon2id vs bcrypt ; pas de réinitialisation de mot de passe par e-mail ni de journal d'audit (niveau 3) ; l'inscription est ouverte (rôle « utilisateur » par défaut).
