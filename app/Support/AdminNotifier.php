<?php

namespace App\Support;

use App\Mail\VisitorRequestMail;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient les administrateurs, par e-mail, de chaque demande envoyée par un visiteur.
 * L'envoi se fait après la réponse au visiteur : une messagerie lente ou en panne ne bloque jamais le site.
 */
class AdminNotifier
{
    /** Administrateurs actifs + adresse « E-mail de réception des demandes » des paramètres, sans doublon. */
    public static function recipients(): array
    {
        return User::where('role', 'admin')->where('is_active', true)->orderBy('id')->pluck('email')
            ->push(setting('notify_email') ?: setting('email'))
            ->filter()->map(fn ($e) => strtolower(trim($e)))->unique()->values()->all();
    }

    public static function contact(ContactMessage $msg): void
    {
        self::send(new VisitorRequestMail(
            subjectLine: 'Nouvelle demande de ' . $msg->name,
            heading: 'Nouvelle demande de contact',
            rows: [
                'Nom' => $msg->name,
                'Structure' => trim($msg->organization . ($msg->structure_type ? ' (' . $msg->structureLabel() . ')' : '')),
                'E-mail' => $msg->email,
                'Téléphone' => $msg->phone,
                'Expertise' => $msg->expertise,
                'Budget' => $msg->budget,
                'Échéance' => $msg->deadline,
                'Page' => $msg->source_url,
            ],
            url: route('admin.messages.show', $msg),
            button: 'Voir la demande',
            body: $msg->message,
            replyEmail: $msg->email,
            replyName: $msg->name,
        ));
    }

    public static function newsletter(NewsletterSubscriber $sub, bool $subscribed): void
    {
        self::send(new VisitorRequestMail(
            subjectLine: ($subscribed ? 'Nouvelle inscription à la newsletter : ' : 'Désinscription de la newsletter : ') . $sub->email,
            heading: $subscribed ? 'Nouvelle inscription à la newsletter' : 'Désinscription de la newsletter',
            rows: ['E-mail' => $sub->email, 'Origine' => $sub->source],
            url: route('admin.newsletter.index'),
            button: 'Voir les abonnés',
        ));
    }

    /** Un e-mail par destinataire : une adresse refusée n'empêche pas les autres d'être prévenus. */
    private static function send(VisitorRequestMail $mail): void
    {
        defer(function () use ($mail) {
            foreach (self::recipients() as $to) {
                try {
                    Mail::to($to)->send(clone $mail);
                } catch (\Throwable $e) {
                    Log::error("Notification non envoyée à {$to} : " . $e->getMessage());
                }
            }
        });
    }
}
