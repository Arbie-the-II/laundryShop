PHPMailer integration (optional)

This project can use PHPMailer for reliable SMTP email delivery. If you want to enable SMTP sending via PHPMailer, follow these steps:

1) Install PHPMailer via Composer (recommended):

```bash
cd path/to/laundryshop
composer require phpmailer/phpmailer
```

2) Configure SMTP environment variables (e.g., in Apache's env, or in your OS):

- MAILER_SMTP_HOST (example: smtp.example.com)
- MAILER_SMTP_PORT (example: 587)
- MAILER_SMTP_USER
- MAILER_SMTP_PASS
- MAILER_FROM_EMAIL
- MAILER_FROM_NAME

3) Restart Apache (or your web server) and ensure `vendor/autoload.php` exists.

The updated `classes/mailer.php` will automatically use PHPMailer if installed; otherwise it falls back to the built-in `mail()` and logs warning messages.

Development note: The application includes an `APP_ENV` config setting in `includes/config.php`. Set it to `production` in your production environment and update your SMTP settings accordingly.

Security note:
- Never store raw credentials in your repo. Use environment variables or a secure mechanism (like Apache's SetEnv or `.env` local files, which should not be committed).
