<?php
/**
 * partials/sidebar.php : menu latéral intégré (tous modules).
 */
$currentPage = $currentPage ?? '';
$menu = [
    ['key' => 'dashboard',               'label' => 'Tableau de bord',     'icon' => 'bi-speedometer2',          'route' => 'dashboard'],
    ['key' => 'utilisateurs',            'label' => 'Utilisateurs',        'icon' => 'bi-people',                'route' => 'utilisateurs'],
    ['key' => 'exploitations',           'label' => 'Exploitations',       'icon' => 'bi-house-door',            'route' => 'exploitations'],
    ['key' => 'experts',                 'label' => 'Experts',             'icon' => 'bi-person-badge',          'route' => 'utilisateurs', 'params' => ['role' => 'expert']],
    ['key' => 'consultations',           'label' => 'Consultations',       'icon' => 'bi-chat-dots',             'route' => 'consultations'],
    ['key' => 'conseils',                'label' => 'Conseils à valider',  'icon' => 'bi-patch-check',           'route' => 'conseils'],
    ['key' => 'rendez-vous',             'label' => 'Rendez-vous',         'icon' => 'bi-calendar-check',        'route' => 'rendez-vous-bo'],
    ['key' => 'conseils-rdv',            'label' => 'Conseils RDV',        'icon' => 'bi-lightbulb',             'route' => 'conseils-rdv-bo'],
    ['key' => 'suivi',                   'label' => 'Cultures',            'icon' => 'bi-flower2',               'route' => 'suivi'],
    ['key' => 'irrigations',             'label' => 'Irrigations',         'icon' => 'bi-droplet',               'route' => 'irrigations'],
    ['key' => 'interventions',           'label' => 'Interventions',       'icon' => 'bi-tools',                 'route' => 'interventions-bo'],
    ['key' => 'meteo',                   'label' => 'Météo agricole',      'icon' => 'bi-cloud-sun',             'route' => 'meteo-bo'],
    ['key' => 'communaute-publications', 'label' => 'Publications',        'icon' => 'bi-journal-text',          'route' => 'communaute-publications-bo'],
    ['key' => 'communaute-categories',   'label' => 'Catégories',          'icon' => 'bi-tags',                  'route' => 'communaute-categories-bo'],
    ['key' => 'communaute-signalements', 'label' => 'Signalements',        'icon' => 'bi-flag',                  'route' => 'communaute-signalements-bo'],
    ['key' => 'communaute-stats',        'label' => 'Stats communauté',    'icon' => 'bi-bar-chart-line',        'route' => 'communaute-statistiques-bo'],
];
?>
    <!-- ======== sidebar-nav start =========== -->
    <aside class="sidebar-nav-wrapper">
        <div class="navbar-logo">
            <a href="<?= url('dashboard') ?>" class="text-white text-decoration-none fs-4 fw-bold d-flex align-items-center">
                <img src="app/Views/assets/images/logo.svg" alt="" width="40" height="40" class="me-2 bg-white rounded p-1">
                <span>Agri<span class="text-warning">Smart</span></span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul class="list-unstyled">
                <?php foreach ($menu as $item): ?>
                    <li class="nav-item<?= isActive($item['key'], $currentPage) ?>">
                        <a href="<?= url($item['route'], $item['params'] ?? []) ?>"><i class="bi <?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>
    <!-- ======== sidebar-nav end =========== -->
