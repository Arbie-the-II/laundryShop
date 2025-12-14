<?php
/**
 * Basic Mailer class using PHP mail().
 * For production, replace with PHPMailer or similar SMTP-backed library.
 */
class Mailer {
    private $from_email;
    private $from_name;

    public function __construct($from_email = null, $from_name = null) {
        require_once __DIR__ . '/../includes/config.php';
        $this->from_email = $from_email ?: MAILER_FROM_EMAIL;
        $this->from_name = $from_name ?: MAILER_FROM_NAME;
    }

    public function send($to, $subject, $message, $html = false) {
        require_once __DIR__ . '/../includes/config.php';
        // If PHPMailer is available via Composer, use it for SMTP support
        $phar_autoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($phar_autoload)) {
            try {
                require $phar_autoload;
                $phpMailerClass = '\\PHPMailer\\PHPMailer\\PHPMailer';
                if (class_exists($phpMailerClass)) {
                    $mail = new $phpMailerClass(true);
                } else {
                    throw new Exception('PHPMailer class not found after autoload');
                }
                // Server settings
                if (!empty(MAILER_SMTP_HOST)) {
                    $mail->isSMTP();
                    $mail->Host = MAILER_SMTP_HOST;
                    $mail->Port = MAILER_SMTP_PORT ?: 25;
                    if (!empty(MAILER_SMTP_USER)) {
                        $mail->SMTPAuth = true;
                        $mail->Username = MAILER_SMTP_USER;
                        $mail->Password = MAILER_SMTP_PASS;
                        $mail->SMTPSecure = 'tls';
                    }
                }
                $mail->setFrom($this->from_email, $this->from_name);
                $mail->addAddress($to);
                $mail->isHTML($html);
                $mail->Subject = $subject;
                $mail->Body = $message;
                $mail->AltBody = $html ? strip_tags($message) : $message;
                $sent = $mail->send();
                return $sent;
            } catch (Exception $e) {
                error_log('PHPMailer send failed: ' . $e->getMessage());
                // Fall back to PHP mail() below
            }
        }

        // Fallback to plain PHP mail() with headers
        $headers = [];
        $headers[] = 'From: ' . $this->from_name . ' <' . $this->from_email . '>';
        if ($html) {
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        }
        $headers_str = implode("\r\n", $headers);

        try {
            $result = mail($to, $subject, $message, $headers_str);
            if (!$result) {
                error_log('Mailer fallback: mail() returned false for ' . $to);
            }
            return $result;
        } catch (Exception $e) {
            error_log("Mailer send failed: " . $e->getMessage());
            return false;
        }
    }
}
