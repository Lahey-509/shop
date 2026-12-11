<?php
/**
 * Table des routes : une adresse = un écran (ou une action).
 * Chaque route appelle une méthode de contrôleur ; le contrôle des droits est fait DANS le contrôleur
 * (Auth::authorize), jamais seulement dans l'interface.
 * Le motif @id:[0-9]+ n'accepte que des chiffres : /clients/abc tombe directement sur la page 404.
 */

// ---- Public
Flight::route('GET /',                  ['AuthController', 'home']);
Flight::route('GET /connexion',         ['AuthController', 'showLogin']);
Flight::route('POST /connexion',        ['AuthController', 'login']);
Flight::route('GET /inscription',       ['AuthController', 'showRegister']);
Flight::route('POST /inscription',      ['AuthController', 'register']);
Flight::route('POST /deconnexion',      ['AuthController', 'logout']);

// ---- Validation AJAX (JSON), partagée par tous les formulaires
Flight::route('POST /api/valider/@form', ['ApiController', 'validate']);

// ---- Tableau de bord
Flight::route('GET /tableau-de-bord',   ['DashboardController', 'index']);

// ---- Clients
Flight::route('GET /clients',                              ['CustomerController', 'index']);
Flight::route('GET /clients/nouveau',                      ['CustomerController', 'create']);
Flight::route('POST /clients/nouveau',                     ['CustomerController', 'store']);
Flight::route('GET /clients/@id:[0-9]+',                   ['CustomerController', 'show']);
Flight::route('GET /clients/@id:[0-9]+/modifier',          ['CustomerController', 'edit']);
Flight::route('POST /clients/@id:[0-9]+/modifier',         ['CustomerController', 'update']);
Flight::route('GET /clients/@id:[0-9]+/supprimer',         ['CustomerController', 'confirmDelete']);
Flight::route('POST /clients/@id:[0-9]+/supprimer',        ['CustomerController', 'destroy']);

// ---- Produits
Flight::route('GET /produits',                             ['ProductController', 'index']);
Flight::route('GET /produits/nouveau',                     ['ProductController', 'create']);
Flight::route('POST /produits/nouveau',                    ['ProductController', 'store']);
Flight::route('GET /produits/@id:[0-9]+/modifier',         ['ProductController', 'edit']);
Flight::route('POST /produits/@id:[0-9]+/modifier',        ['ProductController', 'update']);
Flight::route('GET /produits/@id:[0-9]+/supprimer',        ['ProductController', 'confirmDelete']);
Flight::route('POST /produits/@id:[0-9]+/supprimer',       ['ProductController', 'destroy']);

// ---- Catégories
Flight::route('GET /categories',                           ['CategoryController', 'index']);
Flight::route('POST /categories',                          ['CategoryController', 'store']);
Flight::route('GET /categories/@id:[0-9]+/modifier',       ['CategoryController', 'edit']);
Flight::route('POST /categories/@id:[0-9]+/modifier',      ['CategoryController', 'update']);
Flight::route('GET /categories/@id:[0-9]+/supprimer',      ['CategoryController', 'confirmDelete']);
Flight::route('POST /categories/@id:[0-9]+/supprimer',     ['CategoryController', 'destroy']);

// ---- Commandes
Flight::route('GET /commandes',                            ['OrderController', 'index']);
Flight::route('GET /commandes/nouvelle',                   ['OrderController', 'create']);
Flight::route('POST /commandes/nouvelle',                  ['OrderController', 'store']);
Flight::route('GET /commandes/@id:[0-9]+',                 ['OrderController', 'show']);
Flight::route('GET /commandes/@id:[0-9]+/modifier',        ['OrderController', 'edit']);
Flight::route('POST /commandes/@id:[0-9]+/modifier',       ['OrderController', 'update']);
Flight::route('GET /commandes/@id:[0-9]+/supprimer',       ['OrderController', 'confirmDelete']);
Flight::route('POST /commandes/@id:[0-9]+/supprimer',      ['OrderController', 'destroy']);

// ---- Profil
Flight::route('GET /profil',                               ['ProfileController', 'show']);
Flight::route('POST /profil',                              ['ProfileController', 'update']);
Flight::route('POST /profil/mot-de-passe',                 ['ProfileController', 'updatePassword']);

// ---- Administration des comptes (administrateur uniquement)
Flight::route('GET /admin/utilisateurs',                   ['UserAdminController', 'index']);
Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role',  ['UserAdminController', 'setRole']);
Flight::route('POST /admin/utilisateurs/@id:[0-9]+/actif', ['UserAdminController', 'toggleActif']);

// ---- Corbeille (administrateur) : restauration et suppression définitive
Flight::route('GET /corbeille',                                                   ['TrashController', 'index']);
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', ['TrashController', 'restore']);
Flight::route('GET /corbeille/@type:[a-z]+/@id:[0-9]+/supprimer',  ['TrashController', 'confirmPurge']);
Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/supprimer', ['TrashController', 'purge']);
