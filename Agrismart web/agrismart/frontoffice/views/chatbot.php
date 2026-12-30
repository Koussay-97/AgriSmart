<?php
$pageTitle   = 'Assistant agricole IA';
$currentPage = 'chatbot';
$regionLabel = ($user instanceof Agriculteur && $user->getRegion() !== '') ? $user->getRegion() : 'non renseignée';
$extraScripts = '<script src="js/chatbot.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <link href="css/chatbot.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<?php require_once __DIR__ . '/includes/page-header.php'; ?>

<section class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="d-flex align-items-center mb-4 gap-3">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center chatbot-avatar">
                    <i class="fa fa-robot fa-lg"></i>
                </div>
                <div>
                    <h2 class="h4 text-primary mb-0">Assistant agricole AgriSmart</h2>
                    <p class="text-muted small mb-0">
                        Bonjour <?= e($user->getNom()) ?> · Région : <?= e($regionLabel) ?>
                    </p>
                </div>
                <button type="button" id="btn-reset" class="btn btn-sm btn-outline-secondary ms-auto" title="Effacer la conversation">
                    <i class="fa fa-undo me-1"></i> Réinitialiser
                </button>
            </div>

            <div id="chatbox">
                <div class="msg-bubble msg-bot">
                    Bonjour <strong><?= e($user->getNom()) ?></strong> !
                    Je suis votre assistant agricole. Posez-moi une question sur vos cultures,
                    l'irrigation, les maladies, le sol ou la météo.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3 mb-3">
                <button type="button" class="btn btn-outline-success chip-btn suggest" data-msg="Comment traiter la rouille sur le blé ?">Rouille du blé</button>
                <button type="button" class="btn btn-outline-primary chip-btn suggest" data-msg="Conseils irrigation goutte-à-goutte">Irrigation</button>
                <button type="button" class="btn btn-outline-warning chip-btn suggest" data-msg="Comment améliorer mon sol argileux ?">Sol argileux</button>
                <button type="button" class="btn btn-outline-danger chip-btn suggest" data-msg="Comment protéger mes cultures du sirocco ?">Sirocco</button>
                <button type="button" class="btn btn-outline-info chip-btn suggest" data-msg="Conseils pour l'olivier">Olivier</button>
                <button type="button" class="btn btn-outline-secondary chip-btn suggest" data-msg="Aide">Aide</button>
            </div>

            <form id="chat-form"
                  data-reply-url="<?= e(url('chatbot-reply')) ?>"
                  data-reset-url="<?= e(url('chatbot-reset')) ?>"
                  data-csrf-token="<?= e(csrf_token()) ?>"
                  class="d-flex gap-2">
                <input type="text" id="chat-input" class="form-control"
                       placeholder="Posez votre question agricole…"
                       maxlength="500" autocomplete="off">
                <button type="submit" id="btn-send" class="btn btn-primary px-4" aria-label="Envoyer">
                    <i class="fa fa-paper-plane"></i>
                </button>
            </form>
            <p class="text-muted text-center small mt-2">
                <i class="fa fa-info-circle me-1"></i>
                Pour des conseils personnalisés,
                <a href="<?= url('rendez-vous-form') ?>">prenez rendez-vous avec un expert</a>
                ou ouvrez une <a href="<?= url('consultation-form') ?>">consultation</a>.
            </p>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
