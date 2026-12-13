<?php

namespace App\Support;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class OutboundMail
{
    /**
     * Align From / Reply-To / headers so providers are less likely to spam-folder OTP mail.
     */
    public static function improve(MessageSending $event): void
    {
        $message = $event->message;
        if (!$message instanceof Email) {
            return;
        }

        $siteName = Branding::name();
        $fromAddress = self::resolvedFromAddress();
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';

        // From must match authenticated SMTP mailbox (esp. Gmail) to avoid spoof flags
        $message->from(new Address($fromAddress, $siteName));

        if (empty($message->getReplyTo())) {
            $message->replyTo(new Address($fromAddress, $siteName));
        }

        $headers = $message->getHeaders();

        // Stable Message-ID on our app domain
        if (!$headers->has('Message-ID')) {
            $headers->addIdHeader('Message-ID', uniqid('gt.', true) . '@' . $appHost);
        }

        // Help inbox providers classify as transactional
        if (!$headers->has('X-Auto-Response-Suppress')) {
            $headers->addTextHeader('X-Auto-Response-Suppress', 'OOF, AutoReply');
        }
        if (!$headers->has('Auto-Submitted')) {
            $headers->addTextHeader('Auto-Submitted', 'auto-generated');
        }
    }

    public static function resolvedFromAddress(): string
    {
        $configured = trim((string) config('mail.from.address'));
        $username = trim((string) config('mail.mailers.smtp.username'));
        $host = strtolower((string) config('mail.mailers.smtp.host'));

        // Gmail/Google Workspace: From must equal the authenticated account
        if ($username !== '' && (str_contains($host, 'gmail.com') || str_contains($host, 'googlemail.com'))) {
            return $username;
        }

        return $configured !== '' ? $configured : ($username !== '' ? $username : 'noreply@localhost');
    }

    public static function applyRuntimeConfig(): void
    {
        $from = self::resolvedFromAddress();
        config([
            'mail.from.address' => $from,
            'mail.from.name' => Branding::name(),
        ]);

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($appHost) {
            config(['mail.mailers.smtp.local_domain' => $appHost]);
        }
    }
}
