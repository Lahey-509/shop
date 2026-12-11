#!/usr/bin/env bash
# ============================================================================
# Test de bout en bout du scénario de démonstration (curl + base SQLite).
# Usage :  php database/init.php && php -S 127.0.0.1:8080 -t public &   puis   bash tests/scenario.sh
# Le script RECRÉE la base de démonstration au début pour être reproductible.
# ============================================================================
BASE="${BASE:-http://127.0.0.1:8080}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
PASS=0; FAIL=0

php "$ROOT/database/init.php" > /dev/null

ok()   { PASS=$((PASS+1)); echo "  [OK]   $1"; }
ko()   { FAIL=$((FAIL+1)); echo "  [ECHEC] $1  (obtenu : $2)"; }
check(){ if [ "$2" = "$3" ]; then ok "$1"; else ko "$1" "$2 / attendu $3"; fi; }
has()  { if grep -q -- "$2" "$TMP/last.html"; then ok "$1"; else ko "$1" "texte « $2 » absent"; fi; }
hasnt(){ if grep -q -- "$2" "$TMP/last.html"; then ko "$1" "texte « $2 » présent"; else ok "$1"; fi; }

# sql "requête" -> première valeur
sql() { php -r '$p=new PDO("sqlite:'"$ROOT"'/storage/shop.sqlite"); $r=$p->query($argv[1]); $v=$r?$r->fetchColumn():""; echo $v;' "$1"; }

# get JAR URL  -> code HTTP ; corps dans $TMP/last.html
get()  { curl -s -b "$TMP/$1.jar" -c "$TMP/$1.jar" -o "$TMP/last.html" -w "%{http_code}" "$BASE$2"; }
# csrf JAR  -> jeton CSRF lu sur une page
csrf() { get "$1" "${2:-/connexion}" > /dev/null; grep -o 'name="_csrf" value="[^"]*"' "$TMP/last.html" | head -1 | sed 's/.*value="//; s/"//'; }
once() { grep -o 'name="_once" value="[^"]*"' "$TMP/last.html" | head -1 | sed 's/.*value="//; s/"//'; }
# post JAR URL data... -> code HTTP
post() { local j=$1 u=$2; shift 2; curl -s -b "$TMP/$j.jar" -c "$TMP/$j.jar" -o "$TMP/last.html" -w "%{http_code}" "$BASE$u" "$@"; }
login(){ local t; t=$(csrf "$1" /connexion); post "$1" /connexion --data-urlencode "_csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=$3"; }

echo "== 1. Visiteur : pages protégées =="
check "Visiteur sur /clients -> redirection connexion" "$(get v /clients)" 303
check "Page publique /inscription" "$(get v /inscription)" 200
check "Adresse inexistante -> 404" "$(get v /nimporte-quoi)" 404

echo "== 2. Inscription (erreur volontaire puis correction) puis connexion =="
T=$(csrf u /inscription); O=$(once)
check "Inscription invalide -> 422" "$(post u /inscription --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=A&prenom=B&email=pasunmail&telephone=12&password=abc&confirm_password=xyz")" 422
has "Message d'erreur près du champ e-mail" "pas valide"
has "Saisie conservée" 'value="A"'
check "Inscription valide -> redirection" "$(post u /inscription --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=Rabary&prenom=Lova&email=lova@test.mg&telephone=0341234567&password=Motdepasse1&confirm_password=Motdepasse1&role=administrateur")" 303
check "Le rôle envoyé dans l'inscription est ignoré" "$(sql "select role from users where email='lova@test.mg'")" utilisateur
check "Mot de passe haché (bcrypt)" "$(sql "select substr(password_hash,1,4) from users where email='lova@test.mg'")" '$2y$'
check "Double envoi du même formulaire : un seul compte" "$(post u /inscription --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=Rabary&prenom=Lova&email=lova2@test.mg&telephone=0341234567&password=Motdepasse1&confirm_password=Motdepasse1" >/dev/null; sql "select count(*) from users where email like 'lova%@test.mg'")" 1
check "Connexion" "$(login u lova@test.mg Motdepasse1)" 303
check "Erreur de connexion générique" "$(login bad lova@test.mg faux)" 401
has "Message sans révéler l'existence du compte" "E-mail ou mot de passe incorrect"

echo "== 3. Client : erreur, création, détail, 404 =="
T=$(csrf u /clients/nouveau); O=$(once)
check "Création invalide -> 422" "$(post u /clients/nouveau --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=X&telephone=abc")" 422
has "Erreur téléphone" "chiffres"
check "Création valide" "$(post u /clients/nouveau --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=Rakoto&prenom=Jean&telephone=034 98 765 43&email=jean@test.mg&adresse=Lot 5")" 303
CID=$(sql "select id from customers where email='jean@test.mg'")
check "Téléphone normalisé" "$(sql "select telephone from customers where id=$CID")" 0349876543
check "Détail du client" "$(get u /clients/$CID)" 200
check "Identifiant inexistant -> 404" "$(get u /clients/99999)" 404
check "Identifiant non numérique -> 404" "$(get u /clients/abc)" 404
check "E-mail déjà pris refusé" "$(T2=$(csrf u /clients/nouveau); O2=$(once); post u /clients/nouveau --data-urlencode "_csrf=$T2" --data-urlencode "_once=$O2" -d "nom=Autre&telephone=0341111111&email=jean@test.mg")" 422

echo "== 4. Commande de deux lignes, stock, total, double envoi =="
STOCK1=$(sql "select stock from products where id=1"); STOCK2=$(sql "select stock from products where id=2")
T=$(csrf u "/commandes/nouvelle?client=$CID"); O=$(once)
check "Commande sans ligne -> 422" "$(post u /commandes/nouvelle --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "customer_id=$CID&product_id[]=&quantite[]=1")" 422
check "Commande avec stock insuffisant -> 422" "$(post u /commandes/nouvelle --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "customer_id=$CID&product_id[]=1&quantite[]=9999")" 422
has "Message de stock" "Stock insuffisant"
check "Commande valide" "$(post u /commandes/nouvelle --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "customer_id=$CID&product_id[]=1&quantite[]=2&product_id[]=2&quantite[]=1")" 303
OID=$(sql "select max(id) from orders")
check "Total = 2x21000 + 9500" "$(sql "select sum(quantite*unit_price) from order_lines where order_id=$OID")" 51500
check "Stock produit 1 décrémenté" "$(sql "select stock from products where id=1")" $((STOCK1-2))
check "Rejouer le même envoi ne crée pas de doublon" "$(post u /commandes/nouvelle --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "customer_id=$CID&product_id[]=1&quantite[]=2" >/dev/null; sql "select count(*) from orders where customer_id=$CID")" 1
check "Détail de la commande" "$(get u /commandes/$OID)" 200
has "Total affiché" "51"

echo "== 5. Droits : actions interdites =="
check "Utilisateur : supprimer un client (GET) -> 403" "$(get u /clients/$CID/supprimer)" 403
has "Message de refus clair" "ne vous permet"
T=$(csrf u /clients); check "Utilisateur : supprimer un client (POST direct) -> 403" "$(post u /clients/$CID/supprimer --data-urlencode "_csrf=$T")" 403
check "Le client existe toujours" "$(sql "select count(*) from customers where id=$CID and deleted_at is null")" 1
check "Utilisateur : tableau de bord -> 403" "$(get u /tableau-de-bord)" 403
check "Utilisateur : comptes -> 403" "$(get u /admin/utilisateurs)" 403
check "Utilisateur : corbeille -> 403" "$(get u /corbeille)" 403
check "Utilisateur : créer un produit -> 403" "$(get u /produits/nouveau)" 403
check "Utilisateur : produits (lecture) -> 200" "$(get u /produits)" 200
check "POST sans jeton CSRF -> 403" "$(post u /clients/nouveau -d "nom=Pirate&telephone=0341111111")" 403
# propriété des données : commande d'un autre employé
OTHER=$(sql "select id from orders where user_id=3 and deleted_at is null limit 1")
check "Utilisateur : commande d'un autre employé -> 403" "$(get u /commandes/$OTHER)" 403
check "Utilisateur : modifier la commande d'un autre -> 403" "$(get u /commandes/$OTHER/modifier)" 403
check "Utilisateur : liste = ses seules commandes" "$(get u /commandes >/dev/null; grep -c 'href="/commandes/[0-9]*">#' "$TMP/last.html")" 1
T=$(csrf u "/commandes/$OID/modifier")
check "Utilisateur ne peut pas annuler (statut forcé)" "$(post u /commandes/$OID/modifier --data-urlencode "_csrf=$T" -d "statut=cancelled&product_id[]=1&quantite[]=2")" 422
check "Statut inchangé" "$(sql "select statut from orders where id=$OID")" draft

echo "== 6. Modification d'une commande (lignes) et recalcul du total =="
check "Utilisateur modifie les lignes de son brouillon" "$(post u /commandes/$OID/modifier --data-urlencode "_csrf=$T" -d "statut=draft&product_id[]=1&quantite[]=1&product_id[]=2&quantite[]=3&note=ok")" 303
check "Nouveau total = 21000 + 3x9500" "$(sql "select sum(quantite*unit_price) from order_lines where order_id=$OID")" 49500
check "Stock produit 1 rendu puis repris (net -1)" "$(sql "select stock from products where id=1")" $((STOCK1-1))
check "Stock produit 2 net -3" "$(sql "select stock from products where id=2")" $((STOCK2-3))
check "Utilisateur valide son brouillon" "$(post u /commandes/$OID/modifier --data-urlencode "_csrf=$T" -d "statut=validated&product_id[]=1&quantite[]=1&product_id[]=2&quantite[]=3")" 303
check "Commande validée : plus modifiable -> 403" "$(get u /commandes/$OID/modifier)" 403

echo "== 7. Gestionnaire : filtres, tri, cohérence avec le tableau de bord =="
check "Connexion gestionnaire" "$(login g gestionnaire@shop.test 'Shop#2026')" 303
check "Tableau de bord" "$(get g '/tableau-de-bord?jours=30')" 200
CA_DASH=$(grep -o "Chiffre d'affaires</p>" "$TMP/last.html" >/dev/null; php -r '$h=file_get_contents($argv[1]); preg_match("/kpi-value mb-1\">([^<]*)</",$h,$m); echo preg_replace("/\D/","",html_entity_decode($m[1]));' "$TMP/last.html")
DU=$(php -r 'date_default_timezone_set("Indian/Antananarivo"); echo date("Y-m-d", strtotime("-29 days"));')
get g "/commandes?du=$DU" > /dev/null
CA_LIST=$(php -r '$h=file_get_contents($argv[1]); preg_match("/CA de la sélection[^<]*<strong>([^<]*)</",$h,$m); echo preg_replace("/\D/","",html_entity_decode($m[1]));' "$TMP/last.html")
check "CA du tableau de bord = CA de la sélection dans la liste (30 jours)" "$CA_DASH" "$CA_LIST"
check "Filtre statut" "$(get g '/commandes?statut=delivered')" 200
check "Toutes les lignes affichées sont livrées" "$(grep -c 'badge text-bg-success' "$TMP/last.html" | awk '{print ($1>0)?"oui":"non"}')" oui
check "Filtre catégorie + dates + tri" "$(get g "/commandes?categorie=1&du=$DU&au=2099-01-01&sort=total&dir=desc")" 200
check "Recherche sans résultat -> message clair" "$(get g '/commandes?q=zzzzintrouvable')" 200
has "Message « aucune commande »" "Aucune commande ne correspond"
check "Pagination clients page 2" "$(get g '/clients?page=2')" 200
check "Page hors limites ramenée dans l'intervalle" "$(get g '/clients?page=999')" 200
check "Tri par colonne non autorisée ignoré (pas d'injection)" "$(get g "/clients?sort=nom;DROP%20TABLE%20users")" 200
check "Table users toujours là" "$(sql "select count(*) from users")" 5
check "Recherche avec apostrophe (SQL préparé)" "$(get g "/clients?q=O'Brien%22%20OR%201=1")" 200

echo "== 8. Annulation par le gestionnaire (stock rendu) =="
S1=$(sql "select stock from products where id=1")
T=$(csrf g "/commandes/$OID/modifier")
check "Annulation" "$(post g /commandes/$OID/modifier --data-urlencode "_csrf=$T" -d "statut=cancelled")" 303
check "Statut annulé" "$(sql "select statut from orders where id=$OID")" cancelled
check "Stock remis" "$(sql "select stock from products where id=1")" $((S1+1))
check "Annulée : plus de transition" "$(get g /commandes/$OID/modifier)" 200

echo "== 9. Suppression avec confirmation et données liées =="
check "Page de confirmation" "$(get g /clients/$CID/supprimer)" 200
has "Nombre de commandes liées affiché" "commande"
T=$(csrf g "/clients/$CID/supprimer")
check "Suppression (POST)" "$(post g /clients/$CID/supprimer --data-urlencode "_csrf=$T")" 303
check "Suppression logique : ligne conservée" "$(sql "select count(*) from customers where id=$CID and deleted_at is not null")" 1
check "Client absent de la liste -> 404 sur sa fiche" "$(get g /clients/$CID)" 404
check "Ses commandes restent" "$(sql "select count(*) from orders where customer_id=$CID")" 1
check "Gestionnaire : corbeille interdite" "$(get g /corbeille)" 403

echo "== 10. Administrateur : corbeille, suppression définitive =="
check "Connexion admin" "$(login a admin@shop.test 'Shop#2026')" 303
check "Corbeille" "$(get a '/corbeille?type=clients')" 200
has "Le client supprimé y figure" "Jean Rakoto"
T=$(csrf a "/corbeille/clients/$CID/supprimer")
check "Purge bloquée (commandes liées)" "$(post a /corbeille/clients/$CID/supprimer --data-urlencode "_csrf=$T")" 303
check "Client toujours en base" "$(sql "select count(*) from customers where id=$CID")" 1
check "Restauration" "$(post a /corbeille/clients/$CID/restaurer --data-urlencode "_csrf=$T")" 303
check "Client restauré" "$(sql "select count(*) from customers where id=$CID and deleted_at is null")" 1
# client sans commande : suppression logique puis définitive
T=$(csrf a /clients/nouveau); O=$(once)
post a /clients/nouveau --data-urlencode "_csrf=$T" --data-urlencode "_once=$O" -d "nom=Temporaire&telephone=0341111111" > /dev/null
TID=$(sql "select max(id) from customers")
post a /clients/$TID/supprimer --data-urlencode "_csrf=$T" > /dev/null
post a /corbeille/clients/$TID/supprimer --data-urlencode "_csrf=$T" > /dev/null
check "Suppression définitive d'un client sans commande" "$(sql "select count(*) from customers where id=$TID")" 0
echo "== 11. Comptes (admin) =="
check "Liste des comptes" "$(get a /admin/utilisateurs)" 200
UID_L=$(sql "select id from users where email='lova@test.mg'")
check "Promotion en gestionnaire" "$(post a /admin/utilisateurs/$UID_L/role --data-urlencode "_csrf=$T" -d "role=gestionnaire")" 303
check "Rôle modifié" "$(sql "select role from users where id=$UID_L")" gestionnaire
check "Rôle invalide refusé" "$(post a /admin/utilisateurs/$UID_L/role --data-urlencode "_csrf=$T" -d "role=root" >/dev/null; sql "select role from users where id=$UID_L")" gestionnaire
ADMIN_ID=$(sql "select id from users where email='admin@shop.test'")
post a /admin/utilisateurs/$ADMIN_ID/role --data-urlencode "_csrf=$T" -d "role=utilisateur" > /dev/null
check "L'admin ne peut pas se rétrograder" "$(sql "select role from users where id=$ADMIN_ID")" administrateur
post a /admin/utilisateurs/$UID_L/role --data-urlencode "_csrf=$T" -d "role=utilisateur" > /dev/null

echo "== 12. Profil : rôle intouchable, e-mail, mot de passe =="
T=$(csrf u /profil)
post u /profil --data-urlencode "_csrf=$T" -d "nom=Rabary&prenom=Lova&email=lova@test.mg&telephone=0341234567&role=administrateur" > /dev/null
check "Rôle non modifiable depuis le profil" "$(sql "select role from users where email='lova@test.mg'")" utilisateur
check "Changer d'e-mail sans mot de passe -> 422" "$(post u /profil --data-urlencode "_csrf=$T" -d "nom=Rabary&prenom=Lova&email=nouveau@test.mg&telephone=0341234567")" 422
check "Changer d'e-mail avec mot de passe" "$(post u /profil --data-urlencode "_csrf=$T" -d "nom=Rabary&prenom=Lova&email=nouveau@test.mg&telephone=0341234567&current_password_profile=Motdepasse1")" 303
check "E-mail modifié" "$(sql "select count(*) from users where email='nouveau@test.mg'")" 1
check "Mauvais ancien mot de passe -> 422" "$(post u /profil/mot-de-passe --data-urlencode "_csrf=$T" -d "current_password=faux&password=Nouveau123&confirm_password=Nouveau123")" 422
check "Changement de mot de passe" "$(post u /profil/mot-de-passe --data-urlencode "_csrf=$T" -d "current_password=Motdepasse1&password=Nouveau123&confirm_password=Nouveau123")" 303
check "Déconnexion" "$(post u /deconnexion --data-urlencode "_csrf=$T")" 303
check "Page protégée après déconnexion" "$(get u /commandes)" 303
check "Connexion avec le nouveau mot de passe" "$(login u nouveau@test.mg Nouveau123)" 303

echo "== 13. Limitation des tentatives =="
for i in 1 2 3 4 5; do login bf employe@shop.test mauvais > /dev/null; done
check "Après 5 échecs : compte verrouillé" "$(login bf employe@shop.test 'Shop#2026')" 401
has "Message de verrouillage" "Trop de tentatives"

echo
echo "Résultat : $PASS réussis, $FAIL échec(s)"
rm -rf "$TMP"
[ "$FAIL" -eq 0 ]
