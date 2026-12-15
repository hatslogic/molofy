<?php

namespace App\Modules\Booking\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sends an already rendered email template (subject and body) for a booking.
 */
class BookingTemplateMail extends Mailable
{
    /**
     * Create a new booking template mail instance.
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $body,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(markdown: 'mail.booking-template');
    }
}
