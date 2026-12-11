<?php
/**
 * Tableau de bord : indicateurs clés + un graphique (chiffre d'affaires par jour).
 * Réservé aux responsables.
 */
class DashboardController
{
    public static function index()
    {
        Auth::authorize('dashboard.view');

        // Période choisie : liste blanche (7, 30 ou 90 jours)
        $jours = (int)input('jours', 30, $_GET);
        if (!in_array($jours, [7, 30, 90], true)) {
            $jours = 30;
        }

        $repo = new DashboardRepository(Flight::db());
        list($labels, $values) = $repo->revenuePerDay($jours);

        Http::render('dashboard/index', [
            'title'   => 'Tableau de bord',
            'jours'   => $jours,
            'kpis'    => $repo->kpis($jours),
            'labels'  => $labels,
            'values'  => $values,
            'top'     => $repo->topProducts($jours),
            'alerts'  => $repo->stockAlerts(),
            'statuts' => $repo->statusBreakdown($jours),
            'depuis'  => local_dt(DashboardRepository::sinceUtc($jours), 'd/m/Y'),
            'maj'     => local_dt(gmdate('Y-m-d H:i:s'), 'd/m/Y H:i'),
            'crumbs'  => [['Tableau de bord', null]],
        ]);
    }
}
