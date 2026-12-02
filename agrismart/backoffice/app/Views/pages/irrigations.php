<?php
/** pages/irrigations.php. Variables : $irrigations (Irrigation[]), $proprietaires, $cultures, $cultureId, $statut */
?>
<section class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h2 class="text-primary mb-0">Irrigations</h2>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item">Back Office</li><li class="breadcrumb-item active" aria-current="page">Irrigations</li></ol></nav>
        </div>
        <a href="<?= url('irrigation-form') ?>" class="btn btn-primary rounded-pill"><i class="bi bi-plus-lg"></i> Ajouter une irrigation</a>
    </div>
    <div class="card p-3 mb-4">
        <form method="get" action="index.php" class="row g-2">
            <input type="hidden" name="page" value="irrigations">
            <div class="col-md-6">
                <select name="culture" class="form-select" aria-label="Culture">
                    <option value="0">Toutes les cultures</option>
                    <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $cultureId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['agriculteur_nom'] . ' · ' . $c['nom'] . ' (' . $c['parcelle_nom'] . ')') ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="statut" class="form-select" aria-label="Statut">
                    <option value="">Tous les statuts</option>
                    <?php foreach (Irrigation::LIBELLES as $k => $l): ?><option value="<?= e($k) ?>"<?= $statut === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-funnel"></i></button></div>
        </form>
    </div>
    <div class="card p-3"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Culture</th><th>Agriculteur</th><th>Quantité</th><th>Méthode</th><th>Durée</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$irrigations): ?><tr><td colspan="8" class="text-center text-muted py-4">Aucune irrigation.</td></tr><?php endif; ?>
            <?php foreach ($irrigations as $i): ?>
                <tr>
                    <td><?= e($i->getDate()) ?></td>
                    <td class="fw-semibold"><?= e($i->getCultureNom()) ?> <small class="text-muted">(<?= e($i->getParcelleNom()) ?>)</small></td>
                    <td><?= e($proprietaires[$i->getId()] ?? '—') ?></td>
                    <td><?= e(number_format($i->getQuantiteEau(), 0, ',', ' ')) ?> L</td>
                    <td><?= e($i->getMethode()) ?></td>
                    <td><?= $i->getDuree() ?> min</td>
                    <td><span class="badge <?= $i->isRealisee() ? 'text-bg-success' : 'text-bg-warning' ?>"><?= e(Irrigation::LIBELLES[$i->getStatut()] ?? $i->getStatut()) ?></span></td>
                    <td class="text-end text-nowrap">
                        <?php if (!$i->isRealisee()): ?>
                            <form method="post" action="<?= url('irrigation-done') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i->getId() ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill" title="Marquer comme réalisée"><i class="bi bi-check-lg"></i></button></form>
                        <?php endif; ?>
                        <a href="<?= url('irrigation-form', ['id' => $i->getId()]) ?>" class="btn btn-sm btn-outline-secondary rounded-pill" title="Modifier"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="<?= url('irrigation-delete') ?>" class="d-inline js-confirm" data-confirm="Supprimer cette irrigation ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i->getId() ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Supprimer"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</section>
