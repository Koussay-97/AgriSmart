<?php
/** pages/consultation-form.php. Variables : $target (?Consultation), $agriculteurs, $experts, $exploitations (lignes SQL), $errors */
$editing = $target !== null;
$selA = (int) ($_POST['agriculteur_id'] ?? ($editing ? $target->getAgriculteurId() : 0));
$selE = (int) ($_POST['expert_id'] ?? ($editing ? (int) $target->getExpertId() : 0));
$selX = (int) ($_POST['exploitation_id'] ?? ($editing ? (int) $target->getExploitationId() : 0));
$selS = $_POST['statut'] ?? ($editing ? $target->getStatut() : Consultation::STATUT_OUVERTE);
?>
<section class="page-content">
    <h2 class="text-primary mb-1"><?= $editing ? 'Modifier une consultation' : 'Ajouter une consultation' ?></h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url('consultations') ?>">Consultations</a></li><li class="breadcrumb-item active" aria-current="page"><?= $editing ? '#' . $target->getId() : 'Nouvelle' ?></li></ol></nav>
    <div class="card p-4" style="max-width: 820px;">
        <form method="post" action="<?= url('consultation-form', $editing ? ['id' => $target->getId()] : []) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="agriculteur_id" class="form-label">Agriculteur</label>
                    <select id="agriculteur_id" name="agriculteur_id" data-rules="required" class="form-select<?= isset($errors['agriculteur_id']) ? ' is-invalid' : '' ?>">
                        <option value="">Choisir...</option>
                        <?php foreach ($agriculteurs as $a): ?><option value="<?= $a->getId() ?>"<?= $selA === $a->getId() ? ' selected' : '' ?>><?= e($a->getNom()) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['agriculteur_id'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label for="exploitation_id" class="form-label">Exploitation <span class="text-muted">(optionnel)</span></label>
                    <select id="exploitation_id" name="exploitation_id" class="form-select<?= isset($errors['exploitation_id']) ? ' is-invalid' : '' ?>">
                        <option value="0">Aucune</option>
                        <?php foreach ($exploitations as $x): ?><option value="<?= (int) $x['id'] ?>"<?= $selX === (int) $x['id'] ? ' selected' : '' ?>><?= e($x['nom']) ?> (agriculteur #<?= (int) $x['agriculteur_id'] ?>)</option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['exploitation_id'] ?? '') ?></div>
                </div>
                <div class="col-12">
                    <label for="sujet" class="form-label">Sujet</label>
                    <input type="text" id="sujet" name="sujet" data-rules="required|min:5|max:150" value="<?= e($_POST['sujet'] ?? ($editing ? $target->getSujet() : '')) ?>" class="form-control<?= isset($errors['sujet']) ? ' is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= e($errors['sujet'] ?? '') ?></div>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="5" data-rules="required|min:10|max:2000" class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>"><?= e($_POST['description'] ?? ($editing ? $target->getDescription() : '')) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label for="statut" class="form-label">Statut</label>
                    <select id="statut" name="statut" data-rules="required" class="form-select<?= isset($errors['statut']) ? ' is-invalid' : '' ?>">
                        <?php foreach (Consultation::LIBELLES as $k => $l): ?><option value="<?= e($k) ?>"<?= $selS === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['statut'] ?? '') ?></div>
                </div>
                <div class="col-md-6">
                    <label for="expert_id" class="form-label">Expert <span class="text-muted">(obligatoire si « en cours »)</span></label>
                    <select id="expert_id" name="expert_id" class="form-select<?= isset($errors['expert_id']) ? ' is-invalid' : '' ?>">
                        <option value="0">Aucun</option>
                        <?php foreach ($experts as $x): ?><option value="<?= $x->getId() ?>"<?= $selE === $x->getId() ? ' selected' : '' ?>><?= e($x->getNom()) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['expert_id'] ?? '') ?></div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary rounded-pill px-5 mt-4">Enregistrer</button>
            <a href="<?= url('consultations') ?>" class="btn btn-link mt-4">Annuler</a>
        </form>
    </div>
</section>
