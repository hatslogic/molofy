<?php

namespace App\Modules\Provider\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a provider's operators their new private scan link and PIN.
 *
 * It is sent immediately, never queued, so the plain PIN is not stored in the jobs table.
 */
class ProviderScanAccessMail extends Mailable
{
    /**
     * Create a new scan access mail instance.
     */
    public function __construct(
        public readonly string $contactPerson,
        public readonly string $providerName,
        public readonly string $link,
        public readonly string $pin,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your new scan link and PIN'));
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(markdown: 'mail.provider-scan-access');
    }
}
