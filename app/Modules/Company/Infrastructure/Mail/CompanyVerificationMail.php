<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SensitiveParameter;

final class CompanyVerificationMail extends Mailable
{
    use Queueable;

    public function __construct(
        #[SensitiveParameter]
        private readonly string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your company email',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'company::emails.verify-email',
            with: [
                'verificationUrl' => $this->verificationUrl,
            ],
        );
    }
}
