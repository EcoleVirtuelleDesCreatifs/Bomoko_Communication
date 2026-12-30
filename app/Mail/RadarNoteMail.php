<?php

namespace App\Mail;

use App\Support\Veille\Config;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message interne court : source stratégique en panne, pièce qui expire, tâche à faire. */
class RadarNoteMail extends Mailable
{
    /** @param array<int, array{0: string, 1: string}> $lines [titre, précision] */
    public function __construct(public string $heading, public array $lines, public string $button, public string $link)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[' . Config::NAME . '] ' . $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.radar-note', text: 'emails.radar-note-text');
    }
}
