<?php
/**
 * core/mailer.php - envoi d'un email texte, sans bibliothèque.
 * mode 'file' (défaut, pour la démonstration) : l'email est écrit dans storage/mails/.
 * mode 'smtp' : envoi réel via un serveur SMTP en SSL (port 465), ex. Gmail + mot de passe d'application.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $config = require __DIR__ . '/../config/config.php';
    $m = $config['mail'];

    if ($m['mode'] !== 'smtp') {
        $dir = __DIR__ . '/../storage/mails';
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            return false;
        }
        file_put_contents(__DIR__ . '/../storage/.htaccess', "Require all denied\n"); // inaccessible via Apache
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
        return file_put_contents($file, "À : $to\nSujet : $subject\n\n$body\n") !== false;
    }

    $socket = @stream_socket_client('ssl://' . $m['host'] . ':' . (int) $m['port'], $errno, $errstr, 10);
    if (!$socket) {
        error_log("AgriSmart SMTP: $errstr");
        return false;
    }
    stream_set_timeout($socket, 10);

    // Envoie une commande et vérifie le code de réponse du serveur
    $talk = function (?string $cmd, string $expected) use ($socket): void {
        if ($cmd !== null) {
            fwrite($socket, $cmd . "\r\n");
        }
        do {
            $line = fgets($socket, 515);
        } while ($line !== false && isset($line[3]) && $line[3] === '-');
        if ($line === false || strpos($line, $expected) !== 0) {
            throw new RuntimeException('réponse inattendue : ' . trim((string) $line));
        }
    };

    try {
        $talk(null, '220');
        $talk('EHLO localhost', '250');
        $talk('AUTH LOGIN', '334');
        $talk(base64_encode($m['user']), '334');
        $talk(base64_encode($m['pass']), '235');
        $talk('MAIL FROM:<' . $m['from'] . '>', '250');
        $talk('RCPT TO:<' . $to . '>', '250');
        $talk('DATA', '354');
        $message = 'Date: ' . date(DATE_RFC2822) . "\r\n"
            . 'From: AgriSmart <' . $m['from'] . ">\r\n"
            . "To: <$to>\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($body));
        $talk($message . "\r\n.", '250');
        fwrite($socket, "QUIT\r\n");
        return true;
    } catch (RuntimeException $e) {
        error_log('AgriSmart SMTP: ' . $e->getMessage());
        return false;
    } finally {
        fclose($socket);
    }
}
