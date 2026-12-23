<?php
/**
 * dashboard/api.php —Endpoint JSON pour le rafraîchissement automatique.
 *
 * Les chiffres viennent de dashboard_data(), la même fonction que dashboard.php :
 * une seule définition pour chaque indicateur (plus de divergence après 30 s).
 */
require_once __DIR__ . '/../includes/auth.php';
exiger_role(['admin', 'enseignant']);
require_once __DIR__ . '/../includes/dashboard_data.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $u = utilisateur();
    $d = dashboard_data($pdo, est_admin(), (int)$u['id'], (string)$u['nom']);

    $palette = ['#1e40af', '#16a34a', '#d97706', '#dc2626', '#0ea5e9',
                '#8b5cf6', '#ec4899', '#f97316', '#14b8a6', '#64748b'];

    $evolutionDatasets = array_map(
        function ($fl, $i) use ($palette) {
            $color = $palette[$i % count($palette)];
            return [
                'label'           => $fl['label'],
                'data'            => $fl['data'],
                'borderColor'     => $color,
                'backgroundColor' => $color . '20',
                'borderWidth'     => 2.5,
                'pointRadius'     => 4,
                'pointHoverRadius'=> 6,
                'tension'         => 0.3,
                'fill'            => false,
                'spanGaps'        => true,
            ];
        },
        $d['evolution'],
        array_keys($d['evolution'])
    );

    $kpi = $d['kpi'];
    // La carte KPI affiche 0 lorsqu'aucune moyenne n'est disponible.
    $kpi['moyenne_generale'] = $kpi['moyenne_generale'] ?? 0;

    echo json_encode([
        'kpi'           => $kpi,
        'charts'        => [
            'evolution'    => ['datasets' => $evolutionDatasets],
            'tauxReussite' => $d['taux_modules'],
        ],
        'alertesCount'  => $d['alertes_count'],
        'timestamp'     => time(),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

} catch (Throwable $e) {
    http_response_code(500);
    error_log('Dashboard API: ' . $e->getMessage());
    echo json_encode(['error' => 'Erreur serveur']);
}
