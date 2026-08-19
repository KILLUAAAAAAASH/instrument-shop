<?php

/**
 * Interactive SMTP mail configuration helper for the SoundCraft instrument shop.
 *
 * Usage:
 *   php configure_mail.php
 *
 * This writes the MAIL_* variables into the project .env file, so
 * OTP / booking-status / due-reminder emails are delivered to real inboxes.
 */

echo "============================================\n";
echo "  SoundCraft Rentals - Mail Configurator\n";
echo "============================================\n\n";

$envPath = __DIR__ . '/.env';

if (! file_exists($envPath)) {
    echo "❌ .env file not found. Run this from the project root.\n";
    exit(1);
}

echo "Choose a mail provider:\n";
$choices = [
    '1' => 'Mailtrap (free test inbox - great for testing)',
    '2' => 'Brevo / Sendinblue (free tier - sends to real inboxes)',
    '3' => 'Gmail SMTP (needs App Password)',
    '4' => 'Amazon SES (needs AWS keys)',
    '5' => 'Back to log mailer (dev only - emails go to storage/logs/laravel.log)',
];

foreach ($choices as $key => $label) {
    echo "  [{$key}] {$label}\n";
}
$choice = trim((string) readline("\nEnter choice (1-5): "));

// ---------------------------------------------------------------------------
// Build the MAIL_* block to write into .env
// ---------------------------------------------------------------------------
function mailBlock(string $mailer, string $host, string $port, string $username, string $password, string $from, string $fromName): string
{
    return <<<ENV
MAIL_MAILER={$mailer}
MAIL_SCHEME=null
MAIL_HOST={$host}
MAIL_PORT={$port}
MAIL_USERNAME={$username}
MAIL_PASSWORD={$password}
MAIL_FROM_ADDRESS={$from}
MAIL_FROM_NAME="{$fromName}"
MAIL_ENCRYPTION=tls
MAIL_EHLO_DOMAIN=localhost
ENV;
}

switch ($choice) {
    case '1': // Mailtrap
        echo "\n-- Mailtrap --\n";
        $host = trim((string) readline('SMTP Host (default sandbox.smtp.mailtrap.io): ')) ?: 'sandbox.smtp.mailtrap.io';
        $port = trim((string) readline('SMTP Port (default 587): ')) ?: '587';
        $username = trim((string) readline('Mailtrap Username: '));
        $password = trim((string) readline('Mailtrap Password: '));
        $from = trim((string) readline('From email (default noreply@soundcraft.rentals): ')) ?: 'noreply@soundcraft.rentals';
        $block = mailBlock('smtp', $host, $port, $username, $password, $from, 'SoundCraft Rentals');
        break;

    case '2': // Brevo
        echo "\n-- Brevo --\n";
        $host = trim((string) readline('SMTP Host (default smtp-relay.brevo.com): ')) ?: 'smtp-relay.brevo.com';
        $port = trim((string) readline('SMTP Port (default 587): ')) ?: '587';
        $username = trim((string) readline('SMTP Login (your Brevo account email): '));
        $password = trim((string) readline('SMTP Key (xsmtpsib-...): '));
        $from = trim((string) readline('Verified sender email: '));
        if ($from === '') {
            echo "❌ Verified sender email is required for Brevo.\n";
            exit(1);
        }
        $block = mailBlock('smtp', $host, $port, $username, $password, $from, 'SoundCraft Rentals');
        break;

    case '3': // Gmail
        echo "\n-- Gmail --\n";
        $username = trim((string) readline('Gmail address (must enable 2FA + create App Password): '));
        $password = trim((string) readline('Google App Password (16 chars, spaces ok): '));
        if ($username === '' || $password === '') {
            echo "❌ Both Gmail address and App Password are required.\n";
            exit(1);
        }
        $block = mailBlock('smtp', 'smtp.gmail.com', '587', $username, str_replace(' ', '', $password), $username, 'SoundCraft Rentals');
        break;

    case '4': // Amazon SES
        echo "\n-- Amazon SES --\n";
        $host = trim((string) readline('SES SMTP Host (default email-smtp.us-east-1.amazonaws.com): ')) ?: 'email-smtp.us-east-1.amazonaws.com';
        $port = trim((string) readline('SMTP Port (default 587): ')) ?: '587';
        $username = trim((string) readline('SMTP Username (AWS Access Key ID): '));
        $password = trim((string) readline('SMTP Password (AWS Secret Access Key): '));
        $from = trim((string) readline('Verified SES sender email: '));
        if ($from === '') {
            echo "❌ Verified sender email is required for SES.\n";
            exit(1);
        }
        $block = mailBlock('smtp', $host, $port, $username, $password, $from, 'SoundCraft Rentals');
        break;

    case '5': // log
    default:
        $block = <<<ENV
MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=no-reply@soundcraft.rentals
MAIL_FROM_NAME="SoundCraft Rentals"
MAIL_ENCRYPTION=null
ENV;
        break;
}

// ---------------------------------------------------------------------------
// Replace the MAIL_* block in .env (preserve everything else)
// ---------------------------------------------------------------------------
$env = file_get_contents($envPath);

$env = preg_replace(
    '/^MAIL_.*$/m',
    '',
    $env
);

$env = rtrim($env) . "\n\n# --------------------------------------------------------------------\n# Mail configuration (set via php configure_mail.php)\n# --------------------------------------------------------------------\n" . $block . "\n";

file_put_contents($envPath, $env);

$providerLabel = array_key_exists($choice, $choices) ? $choices[$choice] : 'chosen';
echo "\n✅ .env updated with the {$providerLabel} mail settings.\n";

// Clear config cache so new settings take effect
exec('php artisan config:clear 2>&1', $out, $code);
echo implode("\n", $out) . "\n";
echo ($code === 0 ? "✅ Config cache cleared.\n" : "⚠️ Run 'php artisan config:clear' manually.\n");

echo "\nNext: trigger a test email via:\n  php artisan tinker --execute=\"Mail::raw('test', fn(\\\$m) => \\\$m->to('you@example.com'));\"\n";

echo "\nDone!\n";
