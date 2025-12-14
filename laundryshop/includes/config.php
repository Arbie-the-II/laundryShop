<?php
// Application configuration
// Set to 'production' in production environments
if (!defined('APP_ENV')) define('APP_ENV', 'development');

// Verification resend cooldown seconds (default 10 minutes)
if (!defined('VERIFICATION_RESEND_COOLDOWN')) define('VERIFICATION_RESEND_COOLDOWN', 600);

// PHPMailer or SMTP options (if using PHPMailer via Composer, ensure vendor/autoload.php is present)
if (!defined('MAILER_SMTP_HOST')) define('MAILER_SMTP_HOST', getenv('MAILER_SMTP_HOST'));
if (!defined('MAILER_SMTP_PORT')) define('MAILER_SMTP_PORT', getenv('MAILER_SMTP_PORT'));
if (!defined('MAILER_SMTP_USER')) define('MAILER_SMTP_USER', getenv('MAILER_SMTP_USER'));
if (!defined('MAILER_SMTP_PASS')) define('MAILER_SMTP_PASS', getenv('MAILER_SMTP_PASS'));
if (!defined('MAILER_FROM_EMAIL')) define('MAILER_FROM_EMAIL', getenv('MAILER_FROM_EMAIL') ?: 'no-reply@laundryshop.local');
if (!defined('MAILER_FROM_NAME')) define('MAILER_FROM_NAME', getenv('MAILER_FROM_NAME') ?: 'Laundry Shop');

// Twilio SMS configuration (optional). If not set, SMS notifications remain disabled.
if (!defined('TWILIO_ACCOUNT_SID')) define('TWILIO_ACCOUNT_SID', getenv('TWILIO_ACCOUNT_SID'));
if (!defined('TWILIO_AUTH_TOKEN')) define('TWILIO_AUTH_TOKEN', getenv('TWILIO_AUTH_TOKEN'));
if (!defined('TWILIO_FROM')) define('TWILIO_FROM', getenv('TWILIO_FROM'));
if (!defined('ENABLE_TWILIO_SMS')) define('ENABLE_TWILIO_SMS', getenv('ENABLE_TWILIO_SMS') === '1' ? true : false);

// Developer mode: show extra debug info; set to false in production
if (!defined('DEV_MODE')) define('DEV_MODE', getenv('APP_ENV') !== 'production');

// Default SMS message template (basic)
if (!defined('SMS_VERIFICATION_TEMPLATE')) define('SMS_VERIFICATION_TEMPLATE', 'Hello %s, please verify: %s');

?>
