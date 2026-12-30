<?php
$pageTitle = 'Mot de passe oublié';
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
                <p class="text-center text-muted mb-4">Saisissez votre email pour recevoir un code de vérification.</p>
                <form method="post" action="<?= url('password-forgot') ?>" novalidate data-validate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" data-rules="required|email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= e($email) ?>" required>
                        <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Envoyer le code</button>
                </form>
                <p class="text-center mt-4 mb-0"><a href="<?= url('login') ?>">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
