<?php
// Configuration de l'application. Valeurs lues via la fonction config('cle.sous_cle').
return [
    'app_name' => 'Shop',

    // Fichier de la base SQLite (créé par `php database/init.php`)
    'db_path' => __DIR__ . '/../../storage/shop.sqlite',

    // Fuseau horaire d'affichage. Les dates sont STOCKÉES en UTC dans la base.
    'timezone' => 'Indian/Antananarivo',

    // Nombre de lignes par page dans les listes (pagination côté serveur)
    'per_page' => 10,

    // Limitation des tentatives de connexion (choix du binôme, voir note de recherche)
    'lockout' => [
        'max_attempts'   => 5,   // échecs autorisés ...
        'window_minutes' => 15,  // ... pendant cette fenêtre de temps
    ],

    // Seuil à partir duquel un produit est signalé « stock faible »
    'stock_faible' => 5,

    // Mettre à true (ou variable d'environnement SHOP_DEBUG=1) pour voir les erreurs techniques
    'debug' => getenv('SHOP_DEBUG') === '1',
];
