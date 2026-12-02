<?php
/** pages/parcelle-form.php. Variables : $exploitation (array), $parcelle (?Parcelle), $errors, $sols */
$editing = $parcelle !== null;
$selSol = $_POST['typeSol'] ?? ($editing ? $parcelle->getTypeSol() : '');
?>
<section class="page-content">
    <h2 class="text-primary mb-1"><?= $editing ? 'Modifier une parcelle' : 'Ajouter une parcelle' ?></h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('exploitations') ?>">Exploitations</a></li>
        <li class="breadcrumb-item"><a href="<?= url('parcelles', ['exploitation' => $exploitation['id']]) ?>"><?= e($exploitation['nom']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= $editing ? e($parcelle->getNom()) : 'Nouvelle' ?></li>
    </ol></nav>
    <div class="card p-4" style="max-width: 680px;">
        <form method="post" action="<?= url('parcelle-form', ['exploitation' => $exploitation['id']] + ($editing ? ['id' => $parcelle->getId()] : [])) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" id="nom" name="nom" data-rules="required|min:3|max:100" value="<?= e($_POST['nom'] ?? ($editing ? $parcelle->getNom() : '')) ?>" class="form-control<?= isset($errors['nom']) ? ' is-invalid' : '' ?>">
                <div class="invalid-feedback"><?= e($errors['nom'] ?? '') ?></div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="surface" class="form-label">Surface (hectares)</label>
                    <input type="text" id="surface" name="surface" data-rules="required|decimal" value="<?= e($_POST['surface'] ?? ($editing ? $parcelle->getSurface() : '')) ?>" class="form-control<?= isset($errors['surface']) ? ' is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= e($errors['surface'] ?? '') ?></div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="typeSol" class="form-label">Type de sol</label>
                    <select id="typeSol" name="typeSol" data-rules="required" class="form-select<?= isset($errors['typeSol']) ? ' is-invalid' : '' ?>">
                        <option value="">Choisir...</option>
                        <?php foreach ($sols as $s): ?><option value="<?= e($s) ?>"<?= $selSol === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['typeSol'] ?? '') ?></div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-5">Enregistrer</button>
            <a href="<?= url('parcelles', ['exploitation' => $exploitation['id']]) ?>" class="btn btn-link">Annuler</a>
        </form>
    </div>
</section>
