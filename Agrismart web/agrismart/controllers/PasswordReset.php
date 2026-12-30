<?php
/**
 * Logique « mot de passe oublié » : code à 6 chiffres envoyé par email.
 * Le code est stocké haché, expire après 15 minutes, 5 essais maximum, usage unique.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/mailer.php';

class PasswordReset
{
    /** Envoie un code si le compte existe. Ne renvoie rien : la page affiche toujours le même message. */
    public function request(string $email): void
    {
        $user = users()->findByEmail($email);
        if (!$user || !$user->isActif() || $user->getRole() === Utilisateur::ROLE_ADMIN) {
            return;
        }
        $db = Database::getConnexion();

        // Anti-abus : 1 code par minute et 5 par heure
        $stmt = $db->prepare('SELECT COUNT(*) AS heure, COALESCE(SUM(created_at > NOW() - INTERVAL 1 MINUTE), 0) AS minute
                              FROM reinitialisation_mdp WHERE utilisateur_id = :u AND created_at > NOW() - INTERVAL 1 HOUR');
        $stmt->execute(['u' => $user->getId()]);
        $n = $stmt->fetch();
        if ($n['minute'] > 0 || $n['heure'] >= 5) {
            return;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $db->prepare('UPDATE reinitialisation_mdp SET utilise = 1 WHERE utilisateur_id = :u')->execute(['u' => $user->getId()]);
        $db->prepare('INSERT INTO reinitialisation_mdp (utilisateur_id, code_hash, expire_at) VALUES (:u, :h, NOW() + INTERVAL 15 MINUTE)')
           ->execute(['u' => $user->getId(), 'h' => password_hash($code, PASSWORD_DEFAULT)]);

        send_mail($email, 'AgriSmart : votre code de réinitialisation',
            "Bonjour {$user->getNom()},\n\nVotre code de vérification est : $code\n"
            . "Il est valable 15 minutes.\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet email.\n\nL'équipe AgriSmart");
    }

    /** Vérifie le code puis change le mot de passe. @return array erreurs (vide = succès) */
    public function reset(string $email, array $post): array
    {
        $password = (string) ($post['password'] ?? '');
        $errors = users()->passwordErrors($password, (string) ($post['confirm'] ?? ''));
        if ($errors) {
            return $errors; // on ne consomme pas d'essai pour une simple faute de saisie
        }

        $invalid = ['code' => 'Code incorrect ou expiré. Vérifiez-le ou demandez un nouveau code.'];
        $user = users()->findByEmail($email);
        if (!$user || !$user->isActif() || $user->getRole() === Utilisateur::ROLE_ADMIN) {
            return $invalid;
        }
        $db = Database::getConnexion();
        $stmt = $db->prepare('SELECT id, code_hash FROM reinitialisation_mdp
                              WHERE utilisateur_id = :u AND utilise = 0 AND essais < 5 AND expire_at > NOW()
                              ORDER BY id DESC LIMIT 1');
        $stmt->execute(['u' => $user->getId()]);
        $row = $stmt->fetch();
        if (!$row) {
            return $invalid;
        }
        // L'essai est compté AVANT la comparaison (requête atomique)
        $stmt = $db->prepare('UPDATE reinitialisation_mdp SET essais = essais + 1 WHERE id = :id AND essais < 5');
        $stmt->execute(['id' => $row['id']]);
        if ($stmt->rowCount() !== 1 || !password_verify(trim((string) ($post['code'] ?? '')), $row['code_hash'])) {
            return $invalid;
        }

        users()->updatePasswordHash($user->getId(), password_hash($password, PASSWORD_DEFAULT));
        $db->prepare('UPDATE reinitialisation_mdp SET utilise = 1 WHERE id = :id')->execute(['id' => $row['id']]);
        $db->prepare('DELETE FROM tentative_connexion WHERE email = :e')->execute(['e' => $email]);
        return [];
    }
}
