<?php
/**
 * SOURCE UNIQUE des règles de validation (comme dans le squelette fourni).
 * Elle sert à la fois :
 *   - à la validation AJAX en direct (POST /api/valider/<formulaire>) ;
 *   - à la validation « officielle » au moment de l'enregistrement (POST classique).
 * La sécurité reste côté serveur : le JavaScript n'est qu'une aide à l'utilisateur.
 *
 * Chaque méthode retourne ['ok' => bool, 'errors' => [champ => message], 'values' => [valeurs nettoyées]].
 */
class Validator
{
    /** Formulaires validables par AJAX (liste blanche : jamais de nom de méthode venant de l'URL). */
    public static $ajaxForms = [
        'register' => 'validateRegister',
        'customer' => 'validateCustomer',
        'product'  => 'validateProduct',
        'category' => 'validateCategory',
        'profile'  => 'validateProfile',
        'password' => 'validatePassword',
    ];

    // ------------------------------------------------------------ outils
    /** Téléphone : on retire espaces, points, tirets et parenthèses ; ne restent que les chiffres. */
    public static function normalizeTelephone($tel)
    {
        return preg_replace('/[\s.\-()]+/', '', trim((string)$tel));
    }

    private static function txt(array $in, $k)
    {
        $v = $in[$k] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    private static function result(array $errors, array $values)
    {
        return ['ok' => empty($errors), 'errors' => $errors, 'values' => $values];
    }

    private static function checkTelephone($tel, array &$errors)
    {
        if ($tel === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (!preg_match('/^[0-9]+$/', $tel)) {
            $errors['telephone'] = 'Le téléphone ne doit contenir que des chiffres.';
        } elseif (strlen($tel) < 8 || strlen($tel) > 15) {
            $errors['telephone'] = 'Le téléphone doit contenir entre 8 et 15 chiffres.';
        }
    }

    /** Règle de mot de passe : 8 caractères minimum (NIST SP 800-63B), 72 octets maximum (limite de bcrypt). */
    private static function checkNewPassword($pwd, $confirm, array &$errors, $field = 'password', $confirmField = 'confirm_password')
    {
        if (strlen($pwd) < 8) {
            $errors[$field] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($pwd) > 72) {
            $errors[$field] = 'Le mot de passe est trop long (72 caractères maximum).';
        }
        if ($confirm === '') {
            $errors[$confirmField] = 'Veuillez confirmer le mot de passe.';
        } elseif ($pwd !== $confirm) {
            $errors[$confirmField] = 'Les mots de passe ne correspondent pas.';
        }
    }

    // ------------------------------------------------------------ inscription
    public static function validateRegister(array $in, array $ctx = [])
    {
        $errors = [];
        $values = [
            'nom'       => self::txt($in, 'nom'),
            'prenom'    => self::txt($in, 'prenom'),
            'email'     => strtolower(self::txt($in, 'email')),
            'telephone' => self::normalizeTelephone($in['telephone'] ?? ''),
        ];
        $pwd = is_string($in['password'] ?? null) ? $in['password'] : '';
        $confirm = is_string($in['confirm_password'] ?? null) ? $in['confirm_password'] : '';

        if (mb_strlen($values['nom']) < 2) $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['nom']) > 100) $errors['nom'] = 'Le nom est trop long (100 caractères maximum).';
        if (mb_strlen($values['prenom']) < 2) $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['prenom']) > 100) $errors['prenom'] = 'Le prénom est trop long (100 caractères maximum).';

        if ($values['email'] === '') {
            $errors['email'] = "L'e-mail est obligatoire.";
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
            $errors['email'] = "L'e-mail n'est pas valide (exemple : nom@domaine.com).";
        } elseif ((new UserRepository(Flight::db()))->emailExists($values['email'])) {
            $errors['email'] = 'Cet e-mail est déjà utilisé.';
        }

        self::checkTelephone($values['telephone'], $errors);
        self::checkNewPassword($pwd, $confirm, $errors);
        return self::result($errors, $values);
    }

    // ------------------------------------------------------------ client
    public static function validateCustomer(array $in, array $ctx = [])
    {
        $errors = [];
        $values = [
            'nom'       => self::txt($in, 'nom'),
            'prenom'    => self::txt($in, 'prenom'),
            'email'     => strtolower(self::txt($in, 'email')),
            'telephone' => self::normalizeTelephone($in['telephone'] ?? ''),
            'adresse'   => self::txt($in, 'adresse'),
        ];
        $exceptId = (int)($ctx['id'] ?? 0);

        if (mb_strlen($values['nom']) < 2) $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['nom']) > 100) $errors['nom'] = 'Le nom est trop long (100 caractères maximum).';
        if (mb_strlen($values['prenom']) > 100) $errors['prenom'] = 'Le prénom est trop long (100 caractères maximum).';

        // E-mail facultatif, mais s'il est saisi il doit être valide et unique
        if ($values['email'] !== '') {
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
                $errors['email'] = "L'e-mail n'est pas valide (exemple : nom@domaine.com).";
            } elseif ((new CustomerRepository(Flight::db()))->emailExists($values['email'], $exceptId)) {
                $errors['email'] = 'Un autre client utilise déjà cet e-mail.';
            }
        }
        self::checkTelephone($values['telephone'], $errors);
        if (mb_strlen($values['adresse']) > 255) $errors['adresse'] = "L'adresse est trop longue (255 caractères maximum).";
        return self::result($errors, $values);
    }

    // ------------------------------------------------------------ catégorie
    public static function validateCategory(array $in, array $ctx = [])
    {
        $errors = [];
        $values = ['nom' => self::txt($in, 'nom')];
        if (mb_strlen($values['nom']) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($values['nom']) > 60) {
            $errors['nom'] = 'Le nom est trop long (60 caractères maximum).';
        } elseif ((new CategoryRepository(Flight::db()))->nameExists($values['nom'], (int)($ctx['id'] ?? 0))) {
            $errors['nom'] = 'Cette catégorie existe déjà.';
        }
        return self::result($errors, $values);
    }

    // ------------------------------------------------------------ produit
    public static function validateProduct(array $in, array $ctx = [])
    {
        $errors = [];
        $values = [
            'nom'         => self::txt($in, 'nom'),
            'category_id' => self::txt($in, 'category_id'),
            'prix'        => preg_replace('/\s+/', '', self::txt($in, 'prix')),
            'stock'       => preg_replace('/\s+/', '', self::txt($in, 'stock')),
            'description' => self::txt($in, 'description'),
        ];

        if (mb_strlen($values['nom']) < 2) $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['nom']) > 150) $errors['nom'] = 'Le nom est trop long (150 caractères maximum).';

        if (!ctype_digit($values['category_id']) || !(new CategoryRepository(Flight::db()))->find((int)$values['category_id'])) {
            $errors['category_id'] = 'Choisissez une catégorie dans la liste.';
        }
        if ($values['prix'] === '' || !ctype_digit($values['prix'])) {
            $errors['prix'] = 'Le prix doit être un nombre entier positif (en Ariary).';
        } elseif ((int)$values['prix'] > 1000000000) {
            $errors['prix'] = 'Le prix est trop élevé.';
        }
        if ($values['stock'] === '' || !ctype_digit($values['stock'])) {
            $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
        } elseif ((int)$values['stock'] > 1000000) {
            $errors['stock'] = 'Le stock est trop élevé.';
        }
        if (mb_strlen($values['description']) > 500) $errors['description'] = 'La description est trop longue (500 caractères maximum).';
        return self::result($errors, $values);
    }

    // ------------------------------------------------------------ profil
    public static function validateProfile(array $in, array $ctx = [])
    {
        $errors = [];
        $values = [
            'nom'       => self::txt($in, 'nom'),
            'prenom'    => self::txt($in, 'prenom'),
            'email'     => strtolower(self::txt($in, 'email')),
            'telephone' => self::normalizeTelephone($in['telephone'] ?? ''),
        ];
        // Aucun champ « role » n'est lu ici : un rôle envoyé dans la requête est simplement ignoré.
        if (mb_strlen($values['nom']) < 2) $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['nom']) > 100) $errors['nom'] = 'Le nom est trop long (100 caractères maximum).';
        if (mb_strlen($values['prenom']) < 2) $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        elseif (mb_strlen($values['prenom']) > 100) $errors['prenom'] = 'Le prénom est trop long (100 caractères maximum).';
        if ($values['email'] === '') {
            $errors['email'] = "L'e-mail est obligatoire.";
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 150) {
            $errors['email'] = "L'e-mail n'est pas valide (exemple : nom@domaine.com).";
        } elseif ((new UserRepository(Flight::db()))->emailExists($values['email'], (int)($ctx['id'] ?? 0))) {
            $errors['email'] = 'Cet e-mail est déjà utilisé par un autre compte.';
        }
        self::checkTelephone($values['telephone'], $errors);
        return self::result($errors, $values);
    }

    // ------------------------------------------------------------ changement de mot de passe
    // L'ancien mot de passe est vérifié par le contrôleur (il faut le hash de l'utilisateur) ;
    // ici on contrôle seulement la forme des champs.
    public static function validatePassword(array $in, array $ctx = [])
    {
        $errors = [];
        $current = is_string($in['current_password'] ?? null) ? $in['current_password'] : '';
        $pwd = is_string($in['password'] ?? null) ? $in['password'] : '';
        $confirm = is_string($in['confirm_password'] ?? null) ? $in['confirm_password'] : '';

        if ($current === '') $errors['current_password'] = 'Saisissez votre mot de passe actuel.';
        self::checkNewPassword($pwd, $confirm, $errors);
        if ($current !== '' && $pwd !== '' && $current === $pwd && !isset($errors['password'])) {
            $errors['password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }
        return self::result($errors, []);
    }
}
