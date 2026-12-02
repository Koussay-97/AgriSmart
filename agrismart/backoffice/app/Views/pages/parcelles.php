<?php
/** pages/parcelles.php : parcelles d'une exploitation. Variables : $exploitation (ligne SQL + agriculteur_nom), $parcelles (Parcelle[]) */
$total = array_sum(array_map(fn(Parcelle $p) => $p->getSurface(), $parcelles));
?>
<section class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h2 class="text-primary mb-0">Parcelles · <?= e($exploitation['nom']) ?></h2>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= url('exploitations') ?>">Exploitations</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($exploitation['nom']) ?> (<?= e($exploitation['agriculteur_nom']) ?>)</li>
            </ol></nav>
        </div>
        <a href="<?= url('parcelle-form', ['exploitation' => $exploitation['id']]) ?>" class="btn btn-primary rounded-pill"><i class="bi bi-plus-lg"></i> Ajouter une parcelle</a>
    </div>
    <div class="card p-3"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>#</th><th>Nom</th><th>Surface</th><th>Type de sol</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$parcelles): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune parcelle.</td></tr><?php endif; ?>
            <?php foreach ($parcelles as $p): ?>
                <tr>
                    <td><?= $p->getId() ?></td>
                    <td class="fw-semibold"><?= e($p->getNom()) ?></td>
                    <td><?= e(number_format($p->getSurface(), 2, ',', ' ')) ?> ha</td>
                    <td><?= e($p->getTypeSol()) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= url('parcelle-form', ['exploitation' => $exploitation['id'], 'id' => $p->getId()]) ?>" class="btn btn-sm btn-outline-secondary rounded-pill" title="Modifier"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="<?= url('parcelle-delete') ?>" class="d-inline js-confirm" data-confirm="Supprimer la parcelle « <?= e($p->getNom()) ?> » ?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="exploitation" value="<?= (int) $exploitation['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Supprimer"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($parcelles): ?><tfoot><tr><th colspan="2">Surface totale</th><th colspan="3"><?= e(number_format($total, 2, ',', ' ')) ?> ha</th></tr></tfoot><?php endif; ?>
        </table>
    </div></div>
</section>
