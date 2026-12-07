<?php
namespace Native\Core;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class CollaboratorMailer
{
    public static function sendCollaboratorCredentials(
        string $email,
        string $name,
        string $role,
        string $password,
        string $inviterName,
        string $inviterEmail
    ): void {
        $configuration = self::configuration();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !filter_var($inviterEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('L’adresse du collaborateur ou de l’invitant est invalide.');
        }

        $recipientName = self::singleLine($name);
        $inviterName = self::singleLine($inviterName);
        $replyLink = 'mailto:' . $inviterEmail;
        $text = "Bonjour {$recipientName},\r\n\r\n"
            . "L’ingénieur {$inviterName} vous invite à rejoindre son espace de travail sur GénieCivil Assistant.\r\n\r\n"
            . "Vos identifiants de connexion :\r\n"
            . "Adresse : {$email}\r\n"
            . "Rôle : {$role}\r\n"
            . "Mot de passe provisoire : {$password}\r\n\r\n"
            . "Répondre à {$inviterName} : {$replyLink}\r\n\r\n"
            . "Invitation envoyée par {$inviterName} ({$inviterEmail}).\r\n"
            . "{$configuration['from_name']} — {$configuration['from_address']}\r\n";

        $safeRecipientName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeInviterName = htmlspecialchars($inviterName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeRole = htmlspecialchars($role, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safePassword = htmlspecialchars($password, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeInviterEmail = htmlspecialchars($inviterEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeReplyLink = htmlspecialchars($replyLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeFromName = htmlspecialchars($configuration['from_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeFromAddress = htmlspecialchars($configuration['from_address'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<!doctype html><html lang="fr"><body>'
            . '<p>Bonjour ' . $safeRecipientName . ',</p>'
            . '<p>L’ingénieur <strong>' . $safeInviterName . '</strong> vous invite à rejoindre son espace de travail sur GénieCivil Assistant.</p>'
            . '<p><strong>Adresse :</strong> ' . $safeEmail . '<br>'
            . '<strong>Rôle :</strong> ' . $safeRole . '<br>'
            . '<strong>Mot de passe provisoire :</strong> ' . $safePassword . '</p>'
            . '<p><a href="' . $safeReplyLink . '">Répondre à l’ingénieur</a></p>'
            . '<p>Invitation envoyée par ' . $safeInviterName . ' (<a href="mailto:' . $safeInviterEmail . '">' . $safeInviterEmail . '</a>).</p>'
            . '<p>' . $safeFromName . ' — ' . $safeFromAddress . '</p>'
            . '</body></html>';

        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new \RuntimeException('Les dépendances du projet sont absentes. Exécutez composer install.');
        }
        require_once $autoload;

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $configuration['host'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $configuration['username'];
        $mailer->Password = $configuration['password'];
        $mailer->SMTPSecure = $configuration['encryption'] === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port = $configuration['port'];
        $mailer->Timeout = 15;
        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom($configuration['from_address'], $configuration['from_name']);
        $mailer->addAddress($email, $recipientName);
        $mailer->addReplyTo($inviterEmail, $inviterName);
        $mailer->isHTML(true);
        $mailer->Subject = 'Invitation à rejoindre un espace de travail';
        $mailer->Body = $html;
        $mailer->AltBody = $text;

        try {
            $mailer->send();
        } catch (MailException $exception) {
            throw new \RuntimeException(
                'Échec de l’envoi du courriel. Vérifiez les paramètres SMTP et le mot de passe d’application.',
                0,
                $exception
            );
        }
    }

    private static function configuration(): array
    {
        $host = self::environmentValue('MAIL_HOST') ?: self::environmentValue('SMTP_HOST');
        $encryption = strtolower(
            self::environmentValue('MAIL_ENCRYPTION') ?: self::environmentValue('SMTP_ENCRYPTION') ?: 'tls'
        );
        $portValue = self::environmentValue('MAIL_PORT') ?: self::environmentValue('SMTP_PORT');
        $portValue = $portValue !== '' ? $portValue : ($encryption === 'ssl' ? '465' : '587');
        $port = filter_var($portValue, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        $username = self::environmentValue('MAIL_USERNAME') ?: self::environmentValue('SMTP_USERNAME');
        $password = self::environmentValue('MAIL_PASSWORD') ?: self::environmentValue('SMTP_PASSWORD');
        $fromAddress = self::environmentValue('MAIL_FROM_ADDRESS');
        $fromName = self::environmentValue('MAIL_FROM_NAME') ?: 'GénieCivil Assistant';

        if (!preg_match('/\A[a-zA-Z0-9.-]+\z/', $host) ||
            !\in_array($encryption, ['tls', 'ssl'], true) ||
            $port === false ||
            $username === '' ||
            $password === '' ||
            !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException(
                'Configuration e-mail incomplète. Renseignez MAIL_HOST, MAIL_PORT, MAIL_ENCRYPTION, MAIL_USERNAME, MAIL_PASSWORD et MAIL_FROM_ADDRESS dans le fichier .env.'
            );
        }

        return [
            'host' => $host,
            'port' => (int) $port,
            'encryption' => $encryption,
            'username' => $username,
            'password' => $password,
            'from_address' => $fromAddress,
            'from_name' => self::singleLine($fromName),
        ];
    }

    private static function environmentValue(string $name): string
    {
        $value = getenv($name);
        return $value === false ? '' : trim($value);
    }

    private static function singleLine(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }
}