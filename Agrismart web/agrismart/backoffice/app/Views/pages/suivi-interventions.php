<section class="page-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-primary mb-0"><i class="bi bi-tools me-2"></i>Interventions agricoles</h2>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">Back Office</li>
                <li class="breadcrumb-item active" aria-current="page">Interventions</li>
            </ol></nav>
        </div>
        <a class="btn btn-primary rounded-pill" href="<?= url('intervention-admin-form') ?>"><i class="bi bi-plus-lg me-1"></i> Nouvelle intervention</a>
    </div>

    <div class="card p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Culture</th>
                        <th>Parcelle</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Quantité</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$interventions): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucune intervention enregistrée.</td></tr>
                <?php endif; ?>
                <?php foreach ($interventions as $i): ?>
                    <tr>
                        <td class="text-nowrap"><?= e($i['date_intervention']) ?></td>
                        <td class="fw-semibold"><?= e($i['culture_nom']) ?></td>
                        <td><?= e($i['parcelle_nom']) ?></td>
                        <td><span class="badge bg-primary"><?= e(ucfirst($i['type_intervention'])) ?></span></td>
                        <td><?= e($i['description']) ?></td>
                        <td class="text-nowrap"><?= $i['quantite'] !== null ? e($i['quantite'] . ' ' . $i['unite']) : '—' ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= url('intervention-admin-form', ['id' => (int) $i['id']]) ?>">Modifier</a>
                            <form method="post" class="d-inline js-confirm" action="<?= url('intervention-admin-delete') ?>" data-confirm="Supprimer cette intervention ?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
