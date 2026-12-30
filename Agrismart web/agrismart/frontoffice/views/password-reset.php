<?php
$pageTitle = 'Nouveau mot de passe';
$currentPage = 'login';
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
        <div class="col-md-6 col-lg-5">
            <div class="bg-light p-4 p-md-5">
                <p class="text-center text-muted mb-4">Saisissez le code à 6 chiffres reçu par email et votre nouveau mot de passe.</p>
                <form method="post" action="<?= url('password-reset') ?>" novalidate data-validate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="code" class="form-label">Code de vérification</label>
                        <input type="text" id="code" name="code" data-rules="required|min:6|max:6" class="form-control<?= isset($errors['code']) ? ' is-invalid' : '' ?>" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                        <div class="invalid-feedback"><?= e($errors['code'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Nouveau mot de passe</label>
                        <input type="password" id="password" name="password" data-rules="required|password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" required>
                        <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm" class="form-label">Confirmer le mot de passe</label>
                        <input type="password" id="confirm" name="confirm" data-rules="required|match:#password" class="form-control<?= isset($errors['confirm']) ? ' is-invalid' : '' ?>" required>
                        <div class="invalid-feedback"><?= e($errors['confirm'] ?? '') ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Changer le mot de passe</button>
                </form>
                <p class="text-center mt-4 mb-0"><a href="<?= url('password-forgot') ?>">Demander un nouveau code</a></p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
