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
    public string $preheader;
    public array $buttons;

    /** @param array<string, array<string, ?string>> $groups  rubrique => [libellé => valeur] */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $groups,
        public string $url,
        public string $button,
        public ?string $body = null,
        public ?string $replyEmail = null,
        public ?string $replyName = null,
        public ?string $replyPhone = null,
        public ?string $intro = null,
    ) {
        $this->groups = array_filter(array_map(fn ($rows) => array_filter($rows, fn ($v) => filled($v)), $groups));
        $this->preheader = Str::limit(Str::squish((string) ($body ?? $intro)), 110);
        $this->buttons = $this->buttons();
        $this->receivedAt = 'Le ' . now()->locale('fr')->isoFormat('D MMMM YYYY [à] HH:mm');
    }

    /** Répondre et WhatsApp d'abord quand un visiteur attend une réponse ; sinon, le tableau de bord seul. */
    private function buttons(): array
    {
        $buttons = [];
        if ($this->replyEmail) {
            $buttons[] = ['Répondre', 'mailto:' . $this->replyEmail . '?subject=' . rawurlencode('BOMOKO – votre demande')];
        }
        // WhatsApp exige l'indicatif du pays : pas de bouton si le visiteur ne l'a pas donné
        if (preg_match('/^(?:\+|00)(\d{9,15})$/', preg_replace('/[\s().-]/', '', (string) $this->replyPhone), $m)) {
            $buttons[] = ['WhatsApp', 'https://wa.me/' . $m[1]];
        }
        $buttons[] = [$this->button, $this->url];
        return $buttons;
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
