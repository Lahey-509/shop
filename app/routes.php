<?php
require __DIR__.'/helpers.php';
Flight::route('GET /login', [AuthController::class, 'form']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('GET /inscription', [AuthController::class, 'inscriptionForm']);
Flight::route('POST /inscription', [AuthController::class, 'inscription']);
Flight::route('POST /logout', [AuthController::class, 'logout']);
Flight::route('GET /clients', [ClientController::class, 'index']);
Flight::route('GET /clients/nouveau', [ClientController::class, 'form']);
Flight::route('POST /clients/nouveau', [ClientController::class, 'save']);
Flight::route('GET /clients/@id:[0-9]+', [ClientController::class, 'show']);
Flight::route('GET /clients/@id:[0-9]+/modifier', [ClientController::class, 'form']);
Flight::route('POST /clients/@id:[0-9]+/modifier', [ClientController::class, 'save']);
Flight::route('POST /clients/@id:[0-9]+/supprimer', [ClientController::class, 'delete']);

Flight::route('GET /', [CommandeController::class, 'tableau']);
Flight::route('GET /commandes', [CommandeController::class, 'index']);
Flight::route('GET /commandes/nouvelle', [CommandeController::class, 'form']);
Flight::route('POST /commandes/nouvelle', [CommandeController::class, 'save']);
Flight::route('GET /commandes/@id:[0-9]+', [CommandeController::class, 'show']);
Flight::route('POST /commandes/@id:[0-9]+/statut', [CommandeController::class, 'statut']);
Flight::route('GET /produits', [CommandeController::class, 'produits']);
Flight::route('GET /categories', [CommandeController::class, 'categories']);
