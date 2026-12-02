<?php
/** pages/suivi.php : cultures (CRUD). Variables : $stats, $cultures (Culture[]), $proprietaires (id => nom), $q */
?>
<section class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h2 class="text-primary mb-0">Cultures</h2>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item">Back Office</li><li class="breadcrumb-item active" aria-current="page">Suivi agricole</li></ol></nav>
        </div>
        <a href="<?= url('culture-form') ?>" class="btn btn-primary rounded-pill"><i class="bi bi-plus-lg"></i> Ajouter une culture</a>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Cultures suivies', $stats['cultures'], 'bi-flower2'],
            ['Irrigations enregistrées', $stats['irrigations'], 'bi-droplet'],
            ['Irrigations planifiées', $stats['planifiees'], 'bi-calendar-check'],
            ['Eau utilisée (réalisée)', number_format($stats['eau'], 0, ',', ' ') . ' L', 'bi-water'],
        ] as [$label, $value, $icon]): ?>
            <div class="col-6 col-lg-3">
                <div class="card p-3 h-100"><div class="d-flex align-items-center">
                    <i class="bi <?= e($icon) ?> fs-2 me-3 text-primary"></i>
                    <div><div class="fs-4 fw-bold"><?= e($value) ?></div><div class="text-muted small"><?= e($label) ?></div></div>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="get" action="index.php" class="row g-2 mb-3">
        <input type="hidden" name="page" value="suivi">
        <div class="col-md-6"><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Culture ou agriculteur..."></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button></div>
    </form>

    <div class="card p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Culture</th><th>Agriculteur</th><th>Exploitation · Parcelle</th><th>Semis</th><th>Récolte</th><th>Eau utilisée</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$cultures): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucune culture enregistrée.</td></tr>
                <?php endif; ?>
                <?php foreach ($cultures as $c): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($c->getNom()) ?></td>
                        <td><?= e($proprietaires[$c->getId()] ?? '—') ?></td>
                        <td><?= e($c->getExploitationNom()) ?> · <?= e($c->getParcelleNom()) ?></td>
                        <td><?= e($c->getDateSemis()) ?></td>
                        <td><?= e($c->getDateRecolte() ?? '—') ?></td>
                        <td><?= e(number_format($c->getEauTotale(), 0, ',', ' ')) ?> L</td>
                        <td class="text-end text-nowrap">
                            <a href="<?= url('irrigations', ['culture' => $c->getId()]) ?>" class="btn btn-sm btn-outline-primary rounded-pill" title="Irrigations"><i class="bi bi-droplet"></i></a>
                            <a href="<?= url('culture-form', ['id' => $c->getId()]) ?>" class="btn btn-sm btn-outline-secondary rounded-pill" title="Modifier"><i class="bi bi-pencil"></i></a>
                            <form method="post" action="<?= url('culture-delete') ?>" class="d-inline js-confirm" data-confirm="Supprimer la culture « <?= e($c->getNom()) ?> » et ses irrigations ?">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c->getId() ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
