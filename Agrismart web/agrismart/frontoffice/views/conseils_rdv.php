<?php
$pageTitle   = 'Conseils du rendez-vous';
$currentPage = 'rendez-vous';
$breadcrumb  = [['Mes rendez-vous', url('rendez-vous')], [$rdv->getSujet(), null]];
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

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2 class="text-primary mb-0"><i class="fa fa-lightbulb me-2"></i>Conseils reçus</h2>
        <div>
            <?php if ($rdv->peutAjouterConseil()): ?>
                <a href="<?= url('conseil-rdv-form', ['rdv' => $rdv->getId()]) ?>" class="btn btn-primary">
                    <i class="fa fa-plus me-1"></i> Ajouter un conseil
                </a>
            <?php else: ?>
                <span class="btn btn-secondary disabled" title="Rendez-vous annulé">
                    <i class="fa fa-lock me-1"></i> Ajout impossible (RDV annulé)
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-light p-3 mb-4 border-start border-4 border-primary">
        <div class="row g-2 small text-muted align-items-center">
            <div class="col-sm-6 col-md-3">
                <i class="fa fa-user-tie text-primary me-1"></i>
                <strong>Expert :</strong> <?= e($rdv->getExpertNom()) ?>
            </div>
            <div class="col-sm-6 col-md-3">
                <i class="fa fa-clock text-primary me-1"></i>
                <strong>Date :</strong> <?= e(date('d/m/Y à H\hi', strtotime($rdv->getDateHeure()))) ?>
            </div>
            <?php if ($rdv->getLieu() !== ''): ?>
                <div class="col-sm-6 col-md-3">
                    <i class="fa fa-map-marker-alt text-primary me-1"></i>
                    <strong>Lieu :</strong> <?= e($rdv->getLieu()) ?>
                </div>
            <?php endif; ?>
            <div class="col-sm-6 col-md-3">
                <span class="badge <?= e($rdv->getStatutBadgeClass()) ?>"><?= e($rdv->getStatutLabel()) ?></span>
            </div>
        </div>
    </div>

    <?php if (!$rdv->getConseils()): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fa fa-lightbulb fa-2x mb-3 d-block"></i>
            <p class="mb-3">Aucun conseil enregistré pour ce rendez-vous.</p>
            <?php if ($rdv->peutAjouterConseil()): ?>
                <a href="<?= url('conseil-rdv-form', ['rdv' => $rdv->getId()]) ?>" class="btn btn-primary px-4">Ajouter le premier conseil</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($rdv->getConseils() as $conseil): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100 p-4 bg-light <?= $conseil->isApplique() ? 'border-success border-2' : 'border-0' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                            <h6 class="text-primary mb-0"><?= e($conseil->getTitre()) ?></h6>
                            <span class="badge <?= e($conseil->getPrioriteBadgeClass()) ?> flex-shrink-0"><?= e($conseil->getPrioriteLabel()) ?></span>
                        </div>
                        <p class="small text-muted mb-3"><?= nl2br(e($conseil->getContenu())) ?></p>

                        <?php if ($conseil->getDateSuivi()): ?>
                            <p class="small mb-2">
                                <i class="fa fa-calendar-alt text-primary me-1"></i>
                                Suivi prévu : <strong><?= e(date('d/m/Y', strtotime($conseil->getDateSuivi()))) ?></strong>
                            </p>
                        <?php endif; ?>

                        <?php if ($conseil->isApplique()): ?>
                            <p class="small text-success fw-semibold mb-3">
                                <i class="fa fa-check-circle me-1"></i> Appliqué
                            </p>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2 mt-auto pt-2">
                            <a href="<?= url('conseil-rdv-form', ['rdv' => $rdv->getId(), 'id' => $conseil->getId()]) ?>"
                               class="btn btn-sm btn-outline-secondary" title="Modifier">
                                <i class="fa fa-pen"></i>
                            </a>

                            <form method="post" action="<?= url('conseil-rdv-toggle') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="rdv_id" value="<?= $rdv->getId() ?>">
                                <input type="hidden" name="id" value="<?= $conseil->getId() ?>">
                                <input type="hidden" name="applique" value="<?= $conseil->isApplique() ? 0 : 1 ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $conseil->isApplique() ? 'warning' : 'success' ?>"
                                        title="<?= $conseil->isApplique() ? 'Démarquer' : 'Marquer comme appliqué' ?>">
                                    <i class="fa fa-<?= $conseil->isApplique() ? 'undo' : 'check' ?>"></i>
                                </button>
                            </form>

                            <?php if (!$conseil->isApplique()): ?>
                                <form method="post" action="<?= url('conseil-rdv-delete') ?>" class="d-inline js-confirm"
                                      data-confirm="Supprimer ce conseil ? Cette action est irréversible.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="rdv_id" value="<?= $rdv->getId() ?>">
                                    <input type="hidden" name="id" value="<?= $conseil->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                        <i class="fa fa-trash-alt"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline-danger disabled" title="Démarquez ce conseil avant de le supprimer">
                                    <i class="fa fa-lock"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
