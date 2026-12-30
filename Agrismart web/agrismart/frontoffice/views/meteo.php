<?php
$pageTitle   = 'Météo agricole';
$currentPage = 'meteo';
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
            <h2 class="text-primary mb-1"><i class="fa fa-cloud-sun me-2"></i>Météo de mes exploitations</h2>
            <p class="text-muted mb-0">Prévisions à 7 jours, alertes et conseils d'irrigation selon la localisation de votre exploitation.</p>
        </div>
        <?php if (count($exploitations) > 1): ?>
            <form method="get" action="index.php" class="d-flex gap-2">
                <input type="hidden" name="page" value="meteo">
                <select name="exploitation" class="form-select" aria-label="Exploitation">
                    <?php foreach ($exploitations as $ex): ?>
                        <option value="<?= (int) $ex->getId() ?>"<?= $selected && $selected->getId() === $ex->getId() ? ' selected' : '' ?>><?= e($ex->getNom()) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Afficher</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$exploitations): ?>
        <div class="alert alert-info">Ajoutez d'abord une exploitation avec sa localisation pour consulter la météo. <a href="<?= url('exploitation-form') ?>">Ajouter une exploitation</a></div>
    <?php elseif ($error): ?>
        <div class="alert alert-warning"><i class="fa fa-exclamation-triangle me-2"></i><?= e($error) ?></div>
    <?php elseif ($meteo):
        $cur = $meteo['current'];
        [$curLabel, $curIcon] = MeteoService::condition($cur['code']);
    ?>
        <div class="bg-light p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-5">
                    <h4 class="text-primary mb-1"><?= e($selected->getNom()) ?></h4>
                    <p class="text-muted mb-0"><i class="fa fa-map-marker-alt me-1"></i> <?= e($place['nom']) ?><?= $place['admin'] ? ', ' . e($place['admin']) : '' ?></p>
                </div>
                <div class="col-md-3 text-md-center">
                    <i class="fa <?= e(meteoIconFa($curIcon)) ?> fa-3x text-warning mb-2"></i>
                    <div class="fs-1 fw-bold"><?= e(MeteoService::num($cur['temp'])) ?> °C</div>
                    <div class="text-muted"><?= e($curLabel) ?> · ressenti <?= e(MeteoService::num($cur['ressenti'])) ?> °C</div>
                </div>
                <div class="col-md-4">
                    <div class="mb-1"><i class="fa fa-water text-primary me-2"></i> Humidité : <strong><?= (int) $cur['humidite'] ?> %</strong></div>
                    <div class="mb-1"><i class="fa fa-wind text-primary me-2"></i> Vent : <strong><?= e(MeteoService::num($cur['vent'])) ?> km/h</strong></div>
                    <div><i class="fa fa-cloud-rain text-primary me-2"></i> Pluie en cours : <strong><?= e(MeteoService::num($cur['pluie'])) ?> mm</strong></div>
                </div>
            </div>
        </div>

        <?php foreach ($alerts as [$type, $icon, $msg]): ?>
            <div class="alert alert-<?= e($type) ?> py-2"><i class="fa <?= e(meteoIconFa($icon)) ?> me-2"></i><?= e($msg) ?></div>
        <?php endforeach; ?>

        <h4 class="mt-4 mb-3">Prévisions sur 7 jours</h4>
        <div class="row row-cols-2 row-cols-md-4 row-cols-lg-7 g-3 mb-4">
            <?php foreach ($meteo['days'] as $d):
                [$lab, $ico] = MeteoService::condition($d['code']);
            ?>
                <div class="col">
                    <div class="card p-3 h-100 text-center bg-light border-0">
                        <div class="fw-bold mb-2"><?= e(MeteoService::dayLabel($d['date'])) ?></div>
                        <i class="fa <?= e(meteoIconFa($ico)) ?> fa-2x text-primary mb-2" title="<?= e($lab) ?>"></i>
                        <div class="small text-muted mb-1"><?= e($lab) ?></div>
                        <div class="mb-1"><strong><?= e(MeteoService::num($d['tmax'])) ?>°</strong> / <span class="text-muted"><?= e(MeteoService::num($d['tmin'])) ?>°</span></div>
                        <div class="small"><i class="fa fa-tint me-1 text-primary"></i><?= e(MeteoService::num($d['pluie'])) ?> mm (<?= (int) $d['proba'] ?> %)</div>
                        <div class="small"><i class="fa fa-wind me-1 text-muted"></i><?= e(MeteoService::num($d['vent'])) ?> km/h</div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h4 class="mb-3">Conseils agricoles</h4>
        <?php foreach ($advice as [$type, $icon, $msg]): ?>
            <div class="alert alert-<?= e($type) ?> py-2"><i class="fa <?= e(meteoIconFa($icon)) ?> me-2"></i><?= e($msg) ?></div>
        <?php endforeach; ?>
        <p class="small text-muted mt-3">Données : <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>, actualisées toutes les 30 minutes.</p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
