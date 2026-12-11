<?php
/**
 * Pagination CÔTÉ SERVEUR : on ne charge que les lignes de la page demandée
 * (LIMIT/OFFSET) et on compte le total à part avec COUNT(*).
 */
class Paginator
{
    /**
     * @param PDO    $pdo
     * @param string $columns  colonnes du SELECT
     * @param string $fromWhere  « FROM ... JOIN ... WHERE ... » (sans ORDER BY)
     * @param array  $params   paramètres liés (nommés)
     * @param string $orderBy  clause ORDER BY déjà sécurisée (colonnes issues d'une liste blanche)
     * @return array ['rows','total','page','pages','per']
     */
    public static function fetch(PDO $pdo, $columns, $fromWhere, array $params, $orderBy, $page)
    {
        $per = (int)config('per_page', 10);

        $st = $pdo->prepare("SELECT COUNT(*) $fromWhere");
        $st->execute($params);
        $total = (int)$st->fetchColumn();

        $pages = max(1, (int)ceil($total / $per));
        $page = min(max(1, $page), $pages);   // page hors limites -> on revient dans l'intervalle
        $offset = ($page - 1) * $per;

        $st = $pdo->prepare("SELECT $columns $fromWhere ORDER BY $orderBy LIMIT $per OFFSET $offset");
        $st->execute($params);

        return [
            'rows'  => $st->fetchAll(),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
            'per'   => $per,
        ];
    }

    /** Échappe % et _ pour un LIKE ... ESCAPE '\' (la recherche reste littérale). */
    public static function like($text)
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text) . '%';
    }
}
