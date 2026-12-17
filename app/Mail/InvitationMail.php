<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Invitation à rejoindre le tableau de bord : l'invité choisit lui-même son mot de passe. */
class InvitationMail extends Mailable
{
    public function __construct(public User $user, public string $url, public string $by)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre accès au tableau de bord du site BOMOKO');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', text: 'emails.invitation-text');
    }
}
