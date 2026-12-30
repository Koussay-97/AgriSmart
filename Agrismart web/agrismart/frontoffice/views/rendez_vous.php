<?php
$pageTitle   = 'Mes rendez-vous';
$currentPage = 'rendez-vous';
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
        <div>
            <h2 class="text-primary mb-0"><i class="fa fa-calendar-check me-2"></i>Mes rendez-vous</h2>
            <p class="text-muted mb-0">Gérez vos rendez-vous avec vos conseillers et experts agricoles.</p>
        </div>
        <a href="<?= url('rendez-vous-form') ?>" class="btn btn-primary">
            <i class="fa fa-plus me-1"></i> Nouveau rendez-vous
        </a>
    </div>

    <?php if (!$rendezVous): ?>
        <div class="alert alert-info text-center py-5">
            <i class="fa fa-calendar-times fa-2x mb-3 d-block"></i>
            <p class="mb-3">Vous n'avez pas encore de rendez-vous.</p>
            <a href="<?= url('rendez-vous-form') ?>" class="btn btn-primary px-4">Planifier un rendez-vous</a>
        </div>
    <?php else: ?>

        <?php
        $urgents = array_filter($rendezVous, fn($r) => $r->estUrgent());
        if (!empty($urgents)):
        ?>
            <div class="alert alert-warning d-flex align-items-start gap-3 mb-4" role="alert">
                <i class="fa fa-bell fa-lg mt-1 flex-shrink-0"></i>
                <div>
                    <strong>Rappel — rendez-vous proche<?= count($urgents) > 1 ? 's' : '' ?> :</strong>
                    <?php foreach ($urgents as $ru):
                        $delai = $ru->getDelaiEnJours(); ?>
                        <div class="mt-1 small">
                            <i class="fa fa-calendar-alt me-1"></i>
                            <strong><?= e($ru->getSujet()) ?></strong>
                            — <?= e($ru->getExpertNom()) ?>,
                            le <?= e(date('d/m/Y à H\hi', strtotime($ru->getDateHeure()))) ?>
                            <span class="badge bg-danger ms-1">
                                <?= $delai === 0 ? "aujourd'hui" : ($delai === 1 ? 'demain' : "dans {$delai} j") ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php foreach ($rendezVous as $rdv): ?>
                <div class="col-12 col-lg-6">
                    <div class="card h-100 p-4 border-0 bg-light">
                        <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                            <h5 class="text-primary mb-0"><?= e($rdv->getSujet()) ?></h5>
                            <span class="badge <?= e($rdv->getStatutBadgeClass()) ?> flex-shrink-0"><?= e($rdv->getStatutLabel()) ?></span>
                        </div>
                        <ul class="list-unstyled text-muted small mb-3">
                            <li><i class="fa fa-user-tie me-2 text-primary"></i><?= e($rdv->getExpertNom()) ?></li>
                            <li><i class="fa fa-clock me-2 text-primary"></i><?= e(date('d/m/Y à H\hi', strtotime($rdv->getDateHeure()))) ?></li>
                            <?php if ($rdv->getLieu() !== ''): ?>
                                <li><i class="fa fa-map-marker-alt me-2 text-primary"></i><?= e($rdv->getLieu()) ?></li>
                            <?php endif; ?>
                        </ul>

                        <?php if ($rdv->getConseils()): ?>
                            <p class="small fw-semibold mb-1 text-primary">
                                <i class="fa fa-lightbulb me-1"></i><?= count($rdv->getConseils()) ?> conseil(s)
                                (<?= count(array_filter($rdv->getConseils(), fn($c) => $c->isApplique())) ?> appliqué(s))
                            </p>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2 mt-auto pt-3">
                            <a href="<?= url('conseils-rdv', ['rdv' => $rdv->getId()]) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-lightbulb me-1"></i> Conseils
                            </a>
                            <?php if ($rdv->peutEtreModifie()): ?>
                                <a href="<?= url('rendez-vous-form', ['id' => $rdv->getId()]) ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fa fa-pen me-1"></i> Modifier
                                </a>
                            <?php endif; ?>
                            <form method="post" action="<?= url('rendez-vous-delete') ?>" class="d-inline js-confirm"
                                  data-confirm="Supprimer ce rendez-vous et tous ses conseils ? Cette action est irréversible.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $rdv->getId() ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="fa fa-trash-alt me-1"></i> Supprimer
                                </button>
                            </form>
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
