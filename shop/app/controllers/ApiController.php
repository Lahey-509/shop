<?php
/**
 * Validation AJAX générique : POST /api/valider/<formulaire>.
 * Réutilise EXACTEMENT les règles de Validator (une seule source de vérité).
 * Ne modifie jamais la base : renvoie seulement { ok, errors, values } en JSON.
 */
class ApiController
{
    /** Permission requise par formulaire (null = accessible au visiteur, ex. inscription). */
    private static $permissions = [
        'register' => null,
        'customer' => 'clients.create',
        'product'  => 'produits.manage',
        'category' => 'categories.manage',
        'profile'  => 'profil.edit',
        'password' => 'profil.edit',
    ];

    public static function validate($form)
    {
        if (!isset(Validator::$ajaxForms[$form])) {
            Http::json(['ok' => false, 'errors' => ['_global' => 'Formulaire inconnu.'], 'values' => []], 404);
        }

        $perm = self::$permissions[$form];
        if ($perm !== null && !Auth::can($perm)) {
            Http::json(['ok' => false, 'errors' => ['_global' => 'Accès refusé.'], 'values' => []], 403);
        }

        try {
            $method = Validator::$ajaxForms[$form];
            // Profil : l'identifiant vient de la session, jamais du formulaire
            $id = $form === 'profile' ? (int)Auth::id() : (int)input('_id', 0);
            $res = Validator::$method($_POST, ['id' => $id]);
            // Jamais de mot de passe renvoyé : les valeurs de ces formulaires n'en contiennent pas
            Http::json(['ok' => $res['ok'], 'errors' => (object)$res['errors'], 'values' => $res['values']]);
        } catch (Throwable $e) {
            error_log('[validation AJAX] ' . $e->getMessage());
            Http::json(['ok' => false, 'errors' => ['_global' => 'Erreur serveur lors de la validation.'], 'values' => []], 500);
        }
    }
}
