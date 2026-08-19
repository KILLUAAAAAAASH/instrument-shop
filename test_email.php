<?php

/**
 * Send a real test email through the configured mailer.
 *
 * Usage:
 *   php test_email.php you@example.com
 *
 * This verifies that OTP / booking-status / due-reminder emails
 * are reaching a real inbox via the SMTP settings in .env.
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Mail;

$to = $argv[1] ?? null;
if (! $to) {
    echo "Usage: php test_email.php you@example.com\n";
    exit(1);
}

echo "Mailer: " . config('mail.default') . "\n";
echo "From:   " . config('mail.from.address') . " <" . config('mail.from.name') . ">\n";
echo "To:     {$to}\n\n";

try {
    Mail::raw(
        "This is a test email from SoundCraft Rentals.\n\n" .
        "If you can read this, OTP codes and booking confirmations will be delivered to your inbox.\n\n" .
        "- SoundCraft Rentals Team",
        function ($message) use ($to) {
            $message->to($to)
                    ->subject('SoundCraft Rentals - Test Email');
        }
    );

    echo "✅ Test email sent successfully!\n";

    if (config('mail.default') === 'log') {
        echo "\nℹ️  You are using the 'log' mailer.\n";
        echo "   The email was written to: storage/logs/laravel.log\n";
        echo "   Run 'php configure_mail.php' to switch to a real SMTP provider (Brevo, Gmail, Mailtrap, SES).\n";
    } else {
        echo "   Check your inbox (and spam folder) for the test email.\n";
    }
} catch (\Throwable $e) {
    echo "❌ Failed to send test email:\n";
    echo "   " . $e->getMessage() . "\n";
    exit(1);
}

