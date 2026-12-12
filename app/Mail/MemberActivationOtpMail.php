<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MemberActivationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $otp,
        public int $expiresInMinutes = 5
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Aktivasi Akun — Prime Fitness Studio',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.member-activation-otp',
        );
    }
}
