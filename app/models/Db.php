<?php
class Db {
    private static ?PDO $pdo = null;
    public static function get(): PDO {
        if (!self::$pdo) {
            self::$pdo = new PDO('sqlite:'.__DIR__.'/../../database/eshop.db', null, null,
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        }
        return self::$pdo;
    }
    public static function q(string $sql, array $p = []): PDOStatement { $s = self::get()->prepare($sql); $s->execute($p); return $s; }
}
