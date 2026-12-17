<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** E-mail envoyé aux administrateurs pour chaque demande reçue sur le site. */
class VisitorRequestMail extends Mailable
{
    public string $receivedAt;

    /** @param array<string, ?string> $rows */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $rows,
        public string $url,
        public string $button,
        public ?string $body = null,
        public ?string $replyEmail = null,
        public ?string $replyName = null,
    ) {
        $this->rows = array_filter($rows, fn ($v) => filled($v));
        $this->receivedAt = now()->locale('fr')->isoFormat('D MMMM YYYY [à] HH:mm');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Site BOMOKO] ' . Str::squish($this->subjectLine),
            replyTo: $this->replyEmail ? [new Address($this->replyEmail, Str::squish((string) $this->replyName))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.visitor-request', text: 'emails.visitor-request-text');
    }
}
