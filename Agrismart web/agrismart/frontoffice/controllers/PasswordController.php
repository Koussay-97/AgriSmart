<?php
require_once __DIR__ . '/../../controllers/PasswordReset.php';

class PasswordController extends Controller
{
    /** Étape 1 : saisie de l'email. */
    public function forgot(): void
    {
        if (isLoggedIn()) {
            redirect(homeRoute());
        }
        $errors = [];
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email invalide.';
            } else {
                (new PasswordReset())->request($email);
                $_SESSION['reset_email'] = $email;
                flash('Si un compte existe pour cet email, un code vient d\'être envoyé.', 'info');
                redirect('password-reset');
            }
        }
        $this->render('password-forgot', compact('errors', 'email'));
    }

    /** Étape 2 : code + nouveau mot de passe. */
    public function reset(): void
    {
        if (isLoggedIn()) {
            redirect(homeRoute());
        }
        $email = (string) ($_SESSION['reset_email'] ?? '');
        if ($email === '') {
            redirect('password-forgot');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = (new PasswordReset())->reset($email, $_POST);
            if (!$errors) {
                unset($_SESSION['reset_email']);
                flash('Mot de passe modifié. Vous pouvez vous connecter.');
                redirect('login');
            }
        }
        $this->render('password-reset', compact('errors'));
    }
}
