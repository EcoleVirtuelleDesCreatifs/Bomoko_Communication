<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** Accusé de réception envoyé au visiteur (copie de sa demande, inscription à la newsletter). */
class VisitorCopyMail extends Mailable
{
    /**
     * @param array<string, ?string> $rows
     * @param array<int, array{string, string}> $buttons
     */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public string $greeting,
        public string $intro,
        public ?string $body = null,
        public array $rows = [],
        public string $closing = '',
        public array $buttons = [],
        public string $footer = '',
        public ?string $unsubscribeUrl = null,
        public bool $english = false,
    ) {
        $this->rows = array_filter($rows, fn ($v) => filled($v));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine, replyTo: [new Address(setting('notify_email') ?: setting('email'), 'BOMOKO')]);
    }

    /** Signale un envoi automatique : évite les échanges en boucle avec les répondeurs d'absence. */
    public function headers(): Headers
    {
        return new Headers(text: ['Auto-Submitted' => 'auto-replied', 'X-Auto-Response-Suppress' => 'All']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.visitor-copy', text: 'emails.visitor-copy-text');
    }
}
