<?php
/** pages/irrigation-form.php. Variables : $irrigation (?Irrigation), $cultures (lignes SQL), $errors */
$editing = $irrigation !== null;
$selC = (int) ($_POST['culture_id'] ?? ($editing ? $irrigation->getCultureId() : (int) ($_GET['culture'] ?? 0)));
$selM = $_POST['methode'] ?? ($editing ? $irrigation->getMethode() : '');
$selS = $_POST['statut'] ?? ($editing ? $irrigation->getStatut() : Irrigation::STATUT_PLANIFIEE);
?>
<section class="page-content">
    <h2 class="text-primary mb-1"><?= $editing ? 'Modifier une irrigation' : 'Ajouter une irrigation' ?></h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url('irrigations') ?>">Irrigations</a></li><li class="breadcrumb-item active" aria-current="page"><?= $editing ? '#' . $irrigation->getId() : 'Nouvelle' ?></li></ol></nav>
    <div class="card p-4" style="max-width: 720px;">
        <form method="post" action="<?= url('irrigation-form', $editing ? ['id' => $irrigation->getId()] : []) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="culture_id" class="form-label">Culture</label>
                <select id="culture_id" name="culture_id" data-rules="required" class="form-select<?= isset($errors['culture_id']) ? ' is-invalid' : '' ?>">
                    <option value="">Choisir...</option>
                    <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $selC === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['agriculteur_nom'] . ' · ' . $c['nom'] . ' (' . $c['parcelle_nom'] . ')') ?></option><?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['culture_id'] ?? '') ?></div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="date_irrigation" class="form-label">Date</label>
                    <input type="date" id="date_irrigation" name="date_irrigation" data-rules="required|date" value="<?= e($_POST['date_irrigation'] ?? ($editing ? $irrigation->getDate() : date('Y-m-d'))) ?>" class="form-control<?= isset($errors['date_irrigation']) ? ' is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= e($errors['date_irrigation'] ?? '') ?></div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="statut" class="form-label">Statut</label>
                    <select id="statut" name="statut" data-rules="required" class="form-select<?= isset($errors['statut']) ? ' is-invalid' : '' ?>">
                        <?php foreach (Irrigation::LIBELLES as $k => $l): ?><option value="<?= e($k) ?>"<?= $selS === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['statut'] ?? '') ?></div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="quantite_eau" class="form-label">Quantité (litres)</label>
                    <input type="text" id="quantite_eau" name="quantite_eau" data-rules="required|decimal" value="<?= e($_POST['quantite_eau'] ?? ($editing ? $irrigation->getQuantiteEau() : '')) ?>" class="form-control<?= isset($errors['quantite_eau']) ? ' is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= e($errors['quantite_eau'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="duree" class="form-label">Durée (min)</label>
                    <input type="text" id="duree" name="duree" data-rules="required|intrange:1-1440" value="<?= e($_POST['duree'] ?? ($editing ? $irrigation->getDuree() : '')) ?>" class="form-control<?= isset($errors['duree']) ? ' is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= e($errors['duree'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="methode" class="form-label">Méthode</label>
                    <select id="methode" name="methode" data-rules="required" class="form-select<?= isset($errors['methode']) ? ' is-invalid' : '' ?>">
                        <option value="">Choisir...</option>
                        <?php foreach (Irrigation::METHODES as $m): ?><option value="<?= e($m) ?>"<?= $selM === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['methode'] ?? '') ?></div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-5">Enregistrer</button>
            <a href="<?= url('irrigations') ?>" class="btn btn-link">Annuler</a>
        </form>
    </div>
</section>
