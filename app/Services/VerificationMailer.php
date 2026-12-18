<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

/**
 * Sends the sign-up verification code by email, using the SMTP account
 * saved in Admin Settings (Email tab).
 */
class VerificationMailer
{
    public function __construct(private SettingsService $settings)
    {
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function sendCode(string $email, string $code, ?string $name = null): array
    {
        try {
            $this->useSavedSmtp();

            $data = [
                'code' => $code,
                'name' => $name,
                'appName' => 'LocaFam',
                'minutes' => intdiv(OTPService::OTP_TTL, 60),
                'siteUrl' => rtrim(config('app.url'), '/'),
            ];

            Mail::send(
                ['html' => 'emails.verification-code', 'text' => 'emails.verification-code-text'],
                $data,
                fn ($message) => $message->to($email)->subject("{$code} is your LocaFam verification code")
            );

            return ['success' => true];
        } catch (\Throwable $e) {
            report($e);

            return ['success' => false, 'error' => 'Could not send the email. Please try again later.'];
        }
    }

    /**
     * Email a link to choose a new password.
     *
     * @return array{success: bool, error?: string}
     */
    public function sendPasswordReset(\App\Models\User $user, string $url): array
    {
        try {
            $this->useSavedSmtp();

            $data = [
                'name' => $user->name ?: $user->username,
                'username' => $user->username,
                'url' => $url,
                'appName' => 'LocaFam',
                'minutes' => (int) config('auth.passwords.users.expire', 60),
                'siteUrl' => rtrim(config('app.url'), '/'),
            ];

            Mail::send(
                ['html' => 'emails.password-reset', 'text' => 'emails.password-reset-text'],
                $data,
                fn ($message) => $message->to($user->email)->subject('Reset your LocaFam password')
            );

            return ['success' => true];
        } catch (\Throwable $e) {
            report($e);

            return ['success' => false, 'error' => 'Could not send the email. Check the SMTP settings and try again.'];
        }
    }

    /**
     * Point the mailer at the SMTP account from Admin Settings, when one is saved.
     */
    private function useSavedSmtp(): void
    {
        $host = $this->settings->get('smtp_host');
        $username = $this->settings->get('smtp_username');
        $password = $this->settings->get('smtp_password');
        $port = $this->settings->get('smtp_port');

        if (!$host || !$username || !$password || !$port) {
            return; // fall back to the mailer in .env
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) $port,
            'mail.mailers.smtp.encryption' => $this->settings->get('smtp_encryption') ?: 'ssl',
            'mail.mailers.smtp.username' => $username,
            'mail.mailers.smtp.password' => $password,
            'mail.from.address' => $username,
            'mail.from.name' => 'LocaFam',
        ]);

        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();
    }
}
