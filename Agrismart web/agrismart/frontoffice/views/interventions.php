<?php
$pageTitle   = 'Interventions';
$currentPage = 'interventions';
$breadcrumb  = [['Cultures', url('cultures')], ['Interventions : ' . $culture->getNom(), null]];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<?php require_once __DIR__ . '/includes/page-header.php'; ?>

<section class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="text-primary mb-1"><i class="fa fa-tools me-2"></i>Interventions : <?= e($culture->getNom()) ?></h2>
            <p class="text-muted mb-0"><?= e($culture->getExploitationNom()) ?> · <?= e($culture->getParcelleNom()) ?> — Irrigation, fertilisation, traitement et autres opérations.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= url('irrigations', ['culture' => $culture->getId()]) ?>"><i class="fa fa-tint me-1"></i> Irrigation</a>
            <a class="btn btn-primary" href="<?= url('intervention-form', ['culture' => $culture->getId()]) ?>"><i class="fa fa-plus me-1"></i> Ajouter une intervention</a>
        </div>
    </div>

    <?php if (!empty($cultures) && count($cultures) > 1): ?>
        <form method="get" action="index.php" class="row g-2 mb-4">
            <input type="hidden" name="page" value="interventions">
            <div class="col-md-6">
                <select name="culture" class="form-select" aria-label="Choisir une culture">
                    <?php foreach ($cultures as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $culture->getId() ? ' selected' : '' ?>>
                            <?= e($c['nom'] . ' — ' . $c['exploitation_nom'] . ' · ' . $c['parcelle_nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Afficher</button></div>
        </form>
    <?php endif; ?>

    <?php if (!$interventions): ?>
        <div class="alert alert-info">Aucune intervention enregistrée pour cette culture.</div>
    <?php else: ?>
        <div class="bg-light p-3">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Date</th><th>Type</th><th>Description</th><th>Quantité</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($interventions as $i): ?>
                        <tr>
                            <td><?= e(fmtDate($i['date_intervention'])) ?></td>
                            <td><span class="badge bg-primary"><?= e(ucfirst($i['type_intervention'])) ?></span></td>
                            <td><?= e($i['description']) ?></td>
                            <td><?= $i['quantite'] !== null ? e($i['quantite'] . ' ' . $i['unite']) : '—' ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url('intervention-form', ['culture' => $culture->getId(), 'id' => (int) $i['id']]) ?>">Modifier</a>
                                <form method="post" class="d-inline js-confirm" data-confirm="Supprimer cette intervention ?" action="<?= url('intervention-delete') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                    <input type="hidden" name="culture_id" value="<?= $culture->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
