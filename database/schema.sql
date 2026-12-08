PRAGMA foreign_keys = ON;
CREATE TABLE utilisateur(id INTEGER PRIMARY KEY, login TEXT NOT NULL UNIQUE, mot_de_passe TEXT NOT NULL, nom TEXT NOT NULL,
 role TEXT NOT NULL DEFAULT 'utilisateur' CHECK(role IN('utilisateur','gestionnaire','administrateur')));
CREATE TABLE client(id INTEGER PRIMARY KEY, nom TEXT NOT NULL, telephone TEXT, adresse TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE categorie(id INTEGER PRIMARY KEY, nom TEXT NOT NULL UNIQUE);
CREATE TABLE produit(id INTEGER PRIMARY KEY, categorie_id INTEGER NOT NULL REFERENCES categorie(id), designation TEXT NOT NULL, prix INTEGER NOT NULL CHECK(prix>=0), quantite_stock INTEGER NOT NULL CHECK(quantite_stock>=0));
CREATE TABLE commande(id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL REFERENCES client(id), utilisateur_id INTEGER NOT NULL REFERENCES utilisateur(id), note TEXT,
 statut TEXT NOT NULL DEFAULT 'brouillon' CHECK(statut IN('brouillon','validee','livree','annulee')), created_at TEXT NOT NULL DEFAULT (datetime('now','+3 hours')));
CREATE TABLE ligne_commande(id INTEGER PRIMARY KEY, commande_id INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE, produit_id INTEGER NOT NULL REFERENCES produit(id), prix_unitaire INTEGER NOT NULL, quantite INTEGER NOT NULL CHECK(quantite>0));
