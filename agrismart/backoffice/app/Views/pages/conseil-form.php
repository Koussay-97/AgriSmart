<?php
/** pages/conseil-form.php. Variables : $consultation (Consultation), $conseil (?Conseil), $experts, $errors */
$editing = $conseil !== null;
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$selE = (int) ($_POST['expert_id'] ?? ($editing ? (int) $conseil->getExpertId() : (int) $consultation->getExpertId()));
$sens = $post ? !empty($_POST['sensible']) : ($editing && $conseil->isSensible());
$val = $post ? !empty($_POST['valide']) : ($editing && $conseil->isValide());
?>
<section class="page-content">
    <h2 class="text-primary mb-1"><?= $editing ? 'Modifier un conseil' : 'Ajouter un conseil' ?></h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url('consultations') ?>">Consultations</a></li><li class="breadcrumb-item"><a href="<?= url('consultation-show', ['id' => $consultation->getId()]) ?>"><?= e($consultation->getSujet()) ?></a></li><li class="breadcrumb-item active" aria-current="page"><?= $editing ? 'Modifier' : 'Nouveau' ?></li></ol></nav>
    <div class="card p-4" style="max-width: 780px;">
        <form method="post" action="<?= url('conseil-form', $editing ? ['id' => $conseil->getId()] : ['consultation' => $consultation->getId()]) ?>" novalidate data-validate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="expert_id" class="form-label">Expert auteur <span class="text-muted">(optionnel)</span></label>
                <select id="expert_id" name="expert_id" class="form-select<?= isset($errors['expert_id']) ? ' is-invalid' : '' ?>">
                    <option value="0">Aucun</option>
                    <?php foreach ($experts as $x): ?><option value="<?= $x->getId() ?>"<?= $selE === $x->getId() ? ' selected' : '' ?>><?= e($x->getNom()) ?></option><?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['expert_id'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label for="contenu" class="form-label">Conseil</label>
                <textarea id="contenu" name="contenu" rows="7" data-rules="required|min:10|max:3000" class="form-control<?= isset($errors['contenu']) ? ' is-invalid' : '' ?>"><?= e($_POST['contenu'] ?? ($editing ? $conseil->getContenu() : '')) ?></textarea>
                <div class="invalid-feedback"><?= e($errors['contenu'] ?? '') ?></div>
            </div>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="sensible" name="sensible" value="1"<?= $sens ? ' checked' : '' ?>><label class="form-check-label" for="sensible">Conseil sensible (soumis à validation)</label></div>
            <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="valide" name="valide" value="1"<?= $val ? ' checked' : '' ?>><label class="form-check-label" for="valide">Validé / publié (sans effet si le conseil n'est pas sensible : il est alors publié automatiquement)</label></div>
            <button type="submit" class="btn btn-primary rounded-pill px-5">Enregistrer</button>
            <a href="<?= url('consultation-show', ['id' => $consultation->getId()]) ?>" class="btn btn-link">Annuler</a>
        </form>
    </div>
</section>
