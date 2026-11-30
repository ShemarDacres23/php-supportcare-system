<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send an email through the configured SupportCare Gmail SMTP account.
 *
 * Returns true when the email is sent successfully, false otherwise.
 * Email failures are logged and do not interrupt account or ticket creation.
 */
function send_supportcare_email(
    string $recipientEmail,
    string $recipientName,
    string $subject,
    string $htmlBody,
    string $plainBody = ''
): bool {
    try {
        $autoloadPath = dirname(__DIR__, 2) . '/vendor/autoload.php';

        if (!is_file($autoloadPath)) {
            throw new RuntimeException('Composer autoloader was not found.');
        }

        require_once $autoloadPath;

        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = getenv('MAIL_USERNAME') ?: '';
        $mail->Password = getenv('MAIL_PASSWORD') ?: '';
        $mail->Port = (int) (getenv('MAIL_PORT') ?: 587);

        $encryption = strtolower(
            getenv('MAIL_ENCRYPTION') ?: 'tls'
        );

        if ($encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            throw new RuntimeException('Invalid SMTP encryption setting.');
        }

        $fromAddress = getenv('MAIL_FROM_ADDRESS') ?: $mail->Username;
        $fromName = getenv('MAIL_FROM_NAME') ?: 'SupportCare Corporate IT Solutions';

        if (
            $mail->Username === '' ||
            $mail->Password === '' ||
            !filter_var($fromAddress, FILTER_VALIDATE_EMAIL) ||
            !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException('SMTP email configuration is incomplete or invalid.');
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($fromAddress, $fromName);
        $mail->addAddress($recipientEmail, $recipientName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody !== ''
            ? $plainBody
            : trim(strip_tags($htmlBody));

        $mail->send();

        return true;

    } catch (Throwable $e) {
        error_log(
            'SupportCare email delivery failed: ' . $e->getMessage()
        );

        return false;
    }
}
