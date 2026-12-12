<?php

namespace App\Services;

use App\Models\GoogleOAuthToken;
use App\Models\Member;
use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;

class GmailApiService
{
    public const PROVIDER = 'gmail';

    /**
     * Build a configured Google API Client for Gmail OAuth 2.0.
     */
    protected function makeClient(): Client
    {
        $clientConfigPath = (string) config('services.google.gmail.oauth_client');
        if ($clientConfigPath === '' || !is_file($clientConfigPath)) {
            throw new \RuntimeException('File konfigurasi OAuth Gmail tidak ditemukan.');
        }

        $client = new Client();
        $client->setApplicationName('Prime Fitness Studio');
        $client->setAuthConfig($clientConfigPath);
        $client->setScopes([Gmail::GMAIL_SEND]);
        $client->setRedirectUri((string) config('services.google.gmail.redirect_uri'));
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    public function getAuthorizationUrl(string $state): string
    {
        $client = $this->makeClient();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    public function handleCallback(string $code, ?int $adminId = null): GoogleOAuthToken
    {
        $client = $this->makeClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (!is_array($token) || !empty($token['error'])) {
            throw new \RuntimeException('Gagal menukarkan kode otorisasi OAuth Gmail.');
        }

        $existing = GoogleOAuthToken::where('provider', self::PROVIDER)->first();
        $refreshToken = $token['refresh_token'] ?? $existing?->refresh_token;

        if (!$refreshToken) {
            throw new \RuntimeException('Refresh token Gmail tidak diterima. Pastikan persetujuan akses diberikan.');
        }

        $expiresIn = (int) ($token['expires_in'] ?? 3600);

        return GoogleOAuthToken::updateOrCreate(
            ['provider' => self::PROVIDER],
            [
                'email'                 => (string) config('services.google.gmail.sender_email', 'primefitnessstudio2@gmail.com'),
                'access_token'          => $token['access_token'] ?? null,
                'refresh_token'         => $refreshToken,
                'expires_at'            => now()->addSeconds(max(60, $expiresIn - 30)),
                'scopes'                => (string) ($token['scope'] ?? Gmail::GMAIL_SEND),
                'connected_by_admin_id' => $adminId,
            ]
        );
    }

    public function getConnectionRecord(): ?GoogleOAuthToken
    {
        return GoogleOAuthToken::where('provider', self::PROVIDER)->first();
    }

    public function isConnected(): bool
    {
        $record = $this->getConnectionRecord();

        return $record !== null && filled($record->refresh_token);
    }

    public function disconnect(): void
    {
        GoogleOAuthToken::where('provider', self::PROVIDER)->delete();
    }

    public function sendOtpEmail(Member $member, string $toEmail, string $otp, int $expiresInMinutes): void
    {
        if ($toEmail === '') {
            throw new \RuntimeException('Email tujuan member tidak tersedia.');
        }

        $html = view('emails.member-activation-otp', [
            'member'           => $member,
            'otp'              => $otp,
            'expiresInMinutes' => $expiresInMinutes,
        ])->render();

        $this->sendHtmlEmail(
            $toEmail,
            'Kode OTP Aktivasi Akun — Prime Fitness Studio',
            $html
        );
    }

    public function sendHtmlEmail(string $toEmail, string $subject, string $htmlBody): void
    {
        $record = $this->getConnectionRecord();
        if (!$record || !filled($record->refresh_token)) {
            throw new \RuntimeException('Akun Gmail pengirim belum terhubung melalui OAuth 2.0.');
        }

        $client = $this->makeClient();

        if (filled($record->access_token) && $record->expires_at && $record->expires_at->isFuture()) {
            $client->setAccessToken([
                'access_token'  => $record->access_token,
                'refresh_token' => $record->refresh_token,
                'expires_in'    => max(60, now()->diffInSeconds($record->expires_at)),
                'created'       => now()->timestamp,
            ]);
        } else {
            $refreshed = $client->fetchAccessTokenWithRefreshToken($record->refresh_token);
            if (!is_array($refreshed) || !empty($refreshed['error']) || empty($refreshed['access_token'])) {
                throw new \RuntimeException('Gagal memperbarui token akses Gmail API.');
            }

            $record->update([
                'access_token'  => $refreshed['access_token'],
                'refresh_token' => $refreshed['refresh_token'] ?? $record->refresh_token,
                'expires_at'    => now()->addSeconds(max(60, (int) ($refreshed['expires_in'] ?? 3600) - 30)),
            ]);
        }

        $senderEmail = (string) ($record->email ?: config('services.google.gmail.sender_email', 'primefitnessstudio2@gmail.com'));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedBody = rtrim(chunk_split(base64_encode($htmlBody)));

        $rawMime = implode("\r\n", [
            "From: Prime Fitness Studio <{$senderEmail}>",
            "To: <{$toEmail}>",
            "Subject: {$encodedSubject}",
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            $encodedBody,
        ]);

        $message = new Message();
        $message->setRaw(rtrim(strtr(base64_encode($rawMime), '+/', '-_'), '='));

        $this->sendRawGmailMessage($client, $message);
    }

    protected function sendRawGmailMessage(Client $client, Message $message): void
    {
        $gmail = new Gmail($client);
        $gmail->users_messages->send('me', $message);
    }
}
