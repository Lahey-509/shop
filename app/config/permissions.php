<?php
// ============================================================================
// SOURCE UNIQUE des droits : « permission » => rôles autorisés.
// Le Visiteur (non connecté) n'apparaît nulle part : il n'a accès qu'aux pages
// publiques (accueil, connexion, inscription).
// Les contrôleurs appellent Auth::authorize('permission') sur CHAQUE route ;
// les vues utilisent can('permission') uniquement pour masquer les boutons.
// ============================================================================
$tous = ['utilisateur', 'gestionnaire', 'administrateur'];
$responsables = ['gestionnaire', 'administrateur'];

return [
    'dashboard.view'      => $responsables,

    'clients.view'        => $tous,
    'clients.create'      => $tous,
    'clients.edit'        => $tous,
    'clients.delete'      => $responsables,

    'produits.view'       => $tous,
    'produits.manage'     => $responsables,   // créer / modifier / supprimer
    'categories.manage'   => $responsables,

    'commandes.view'      => $tous,           // Utilisateur : uniquement SES commandes
    'commandes.view_all'  => $responsables,   // voir les commandes de tout le monde
    'commandes.create'    => $tous,
    'commandes.edit'      => $tous,           // Utilisateur : seulement les siennes, en attente
    'commandes.cancel'    => $responsables,   // annuler une commande
    'commandes.delete'    => $responsables,   // suppression logique (mise à la corbeille)

    'utilisateurs.manage' => ['administrateur'],
    'corbeille.manage'    => ['administrateur'],   // restaurer / supprimer DÉFINITIVEMENT

    'profil.edit'         => $tous,
];
