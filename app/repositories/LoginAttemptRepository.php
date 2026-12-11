<?php
/**
 * Mémorise les échecs de connexion pour limiter les tentatives (contre le « force brute »).
 */
class LoginAttemptRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function recordFailure($email, $ip)
    {
        $st = $this->pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)');
        $st->execute([strtolower($email), $ip]);
    }

    /** Trop d'échecs récents pour cet e-mail OU depuis cette adresse IP ? */
    public function isLocked($email, $ip)
    {
        $max = (int)config('lockout.max_attempts', 5);
        $window = '-' . (int)config('lockout.window_minutes', 15) . ' minutes';

        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at >= datetime('now', ?)"
        );
        $st->execute([strtolower($email), $window]);
        if ((int)$st->fetchColumn() >= $max) {
            return true;
        }

        // Plafond plus large par adresse IP (plusieurs comptes visés depuis un même poste)
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= datetime('now', ?)"
        );
        $st->execute([$ip, $window]);
        return (int)$st->fetchColumn() >= $max * 4;
    }

    public function clear($email)
    {
        $st = $this->pdo->prepare('DELETE FROM login_attempts WHERE email = ?');
        $st->execute([strtolower($email)]);
    }
}
