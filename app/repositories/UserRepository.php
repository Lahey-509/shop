<?php
/**
 * Accès aux données de la table `users` (requêtes SQL préparées uniquement :
 * jamais de variable collée dans le SQL -> pas d'injection SQL).
 */
class UserRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function find($id)
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([(int)$id]);
        return $st->fetch() ?: null;
    }

    public function findByEmail($email)
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([(string)$email]);
        return $st->fetch() ?: null;
    }

    /** L'e-mail est-il déjà pris ? ($exceptId : ignorer cet utilisateur lors d'une modification) */
    public function emailExists($email, $exceptId = 0)
    {
        $st = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $st->execute([(string)$email, (int)$exceptId]);
        return (bool)$st->fetchColumn();
    }

    public function create($nom, $prenom, $email, $telephone, $hash, $role = 'utilisateur')
    {
        $st = $this->pdo->prepare(
            'INSERT INTO users (nom, prenom, email, telephone, password_hash, role) VALUES (?,?,?,?,?,?)'
        );
        $st->execute([$nom, $prenom, $email, $telephone, $hash, $role]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Met à jour le profil. Le rôle n'est volontairement PAS modifiable ici. */
    public function updateProfile($id, $nom, $prenom, $email, $telephone)
    {
        $st = $this->pdo->prepare('UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?');
        $st->execute([$nom, $prenom, $email, $telephone, (int)$id]);
    }

    public function updatePassword($id, $hash)
    {
        $st = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $st->execute([$hash, (int)$id]);
    }

    public function updateRole($id, $role)
    {
        $st = $this->pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $st->execute([$role, (int)$id]);
    }

    public function setActif($id, $actif)
    {
        $st = $this->pdo->prepare('UPDATE users SET actif = ? WHERE id = ?');
        $st->execute([$actif ? 1 : 0, (int)$id]);
    }

    /** Liste paginée pour l'administration des comptes. */
    public function paginate($q, $sort, $dir, $page)
    {
        $cols = [
            'nom' => 'u.nom COLLATE NOCASE', 'email' => 'u.email COLLATE NOCASE',
            'role' => 'u.role', 'created_at' => 'u.created_at',
        ];
        $where = ['1=1'];
        $p = [];
        if ($q !== '') {
            $where[] = "(u.nom LIKE :q ESCAPE '\\' OR u.prenom LIKE :q ESCAPE '\\' OR u.email LIKE :q ESCAPE '\\')";
            $p[':q'] = Paginator::like($q);
        }
        $from = 'FROM users u WHERE ' . implode(' AND ', $where);
        $order = $cols[$sort] . ' ' . ($dir === 'desc' ? 'DESC' : 'ASC') . ', u.id ASC';
        return Paginator::fetch($this->pdo, 'u.*', $from, $p, $order, $page);
    }

    public function countActiveAdmins()
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role='administrateur' AND actif=1")->fetchColumn();
    }
}
