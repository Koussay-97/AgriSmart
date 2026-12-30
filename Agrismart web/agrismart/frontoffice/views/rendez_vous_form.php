<?php
$editing     = $rdv !== null;
$pageTitle   = $editing ? 'Modifier un rendez-vous' : 'Nouveau rendez-vous';
$currentPage = 'rendez-vous';
$breadcrumb  = [['Mes rendez-vous', url('rendez-vous')], [$editing ? 'Modifier' : 'Nouveau', null]];
$val = fn(string $key, string $fallback = '') => e((string) ($_POST[$key] ?? $fallback));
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
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="bg-light p-4 p-md-5">
                <h2 class="text-primary mb-4">
                    <i class="fa fa-calendar-plus me-2"></i><?= $editing ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous' ?>
                </h2>

                <?php if (!empty($errors['global'])): ?>
                    <div class="alert alert-danger"><?= e($errors['global']) ?></div>
                <?php endif; ?>

                <form method="post"
                      action="<?= url('rendez-vous-form', $editing ? ['id' => $rdv->getId()] : []) ?>"
                      novalidate data-validate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="expert_nom" class="form-label">Nom de l'expert / conseiller</label>
                        <input type="text" id="expert_nom" name="expert_nom" list="experts-list"
                               data-rules="required|min:2|max:100"
                               value="<?= $val('expert_nom', $editing ? $rdv->getExpertNom() : '') ?>"
                               class="form-control<?= isset($errors['expert_nom']) ? ' is-invalid' : '' ?>"
                               placeholder="Ex. : Dr Sami Ben Youssef">
                        <?php if (!empty($experts)): ?>
                            <datalist id="experts-list">
                                <?php foreach ($experts as $ex): ?>
                                    <option value="<?= e($ex['nom']) ?>"><?= e($ex['specialite'] ?: 'Expert') ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        <?php endif; ?>
                        <div class="invalid-feedback"><?= e($errors['expert_nom'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="date_heure" class="form-label">Date et heure</label>
                        <?php
                        $dtVal = $_POST['date_heure'] ?? '';
                        if ($dtVal === '' && $editing) {
                            $dtVal = date('Y-m-d\TH:i', strtotime($rdv->getDateHeure()));
                        }
                        ?>
                        <input type="datetime-local" id="date_heure" name="date_heure"
                               data-rules="required"
                               value="<?= e($dtVal) ?>"
                               class="form-control<?= isset($errors['date_heure']) ? ' is-invalid' : '' ?>">
                        <div class="invalid-feedback"><?= e($errors['date_heure'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="sujet" class="form-label">Sujet</label>
                        <input type="text" id="sujet" name="sujet"
                               data-rules="required|min:5|max:255"
                               value="<?= $val('sujet', $editing ? $rdv->getSujet() : '') ?>"
                               class="form-control<?= isset($errors['sujet']) ? ' is-invalid' : '' ?>"
                               placeholder="Ex. : Diagnostic phytosanitaire">
                        <div class="invalid-feedback"><?= e($errors['sujet'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="lieu" class="form-label">Lieu <span class="text-muted">(optionnel)</span></label>
                        <input type="text" id="lieu" name="lieu"
                               data-rules="max:150"
                               value="<?= $val('lieu', $editing ? $rdv->getLieu() : '') ?>"
                               class="form-control<?= isset($errors['lieu']) ? ' is-invalid' : '' ?>"
                               placeholder="Ex. : En ligne, Délégation de Sidi Bouzid...">
                        <div class="invalid-feedback"><?= e($errors['lieu'] ?? '') ?></div>
                    </div>

                    <?php if ($editing): ?>
                        <div class="mb-3">
                            <label for="statut" class="form-label">Statut</label>
                            <select id="statut" name="statut"
                                    data-rules="required"
                                    class="form-select<?= isset($errors['statut']) ? ' is-invalid' : '' ?>">
                                <?php foreach ($statuts as $s): ?>
                                    <option value="<?= e($s) ?>"
                                        <?= (($_POST['statut'] ?? $rdv->getStatut()) === $s) ? ' selected' : '' ?>>
                                        <?= e(RendezVous::STATUTS_LABELS[$s]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= e($errors['statut'] ?? '') ?></div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="statut" value="en_attente">
                    <?php endif; ?>

                    <div class="mb-4">
                        <label for="notes" class="form-label">Notes <span class="text-muted">(optionnel, max 1 000 caractères)</span></label>
                        <textarea id="notes" name="notes" rows="3"
                                  data-rules="max:1000"
                                  class="form-control<?= isset($errors['notes']) ? ' is-invalid' : '' ?>"
                                  placeholder="Remarques, documents à apporter..."><?= $val('notes', $editing ? $rdv->getNotes() : '') ?></textarea>
                        <div class="invalid-feedback"><?= e($errors['notes'] ?? '') ?></div>
                    </div>

                    <div class="d-flex gap-3 align-items-center">
                        <button type="submit" class="btn btn-primary px-5">Enregistrer</button>
                        <a href="<?= url('rendez-vous') ?>" class="btn btn-link">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
