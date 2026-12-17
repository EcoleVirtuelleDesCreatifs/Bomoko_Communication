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
    /** Seule adresse prévenue des inscriptions et désinscriptions à la newsletter. */
    public const NEWSLETTER_EMAIL = 'info@bomoko-africa.com';

    /** Demandes de contact : administrateurs actifs + adresse « E-mail de réception des demandes » des paramètres, sans doublon. */
    public static function recipients(): array
    {
        return User::where('role', 'admin')->where('is_active', true)->orderBy('id')->pluck('email')
            ->push(setting('notify_email') ?: setting('email'))
            ->filter()->map(fn ($e) => strtolower(trim($e)))->unique()->values()->all();
    }

    public static function contact(ContactMessage $msg): void
    {
        self::send(self::recipients(), new VisitorRequestMail(
            subjectLine: 'Nouvelle demande de ' . $msg->name,
            heading: 'Nouvelle demande de contact',
            groups: [
                'Coordonnées' => [
                    'Nom' => $msg->name,
                    'Structure' => $msg->organization,
                    'Profil' => $msg->structureLabel(),
                    'E-mail' => $msg->email,
                    'Téléphone' => $msg->phone,
                ],
                'Projet' => [
                    'Expertise' => $msg->expertise,
                    'Budget' => $msg->budget,
                    'Échéance' => $msg->deadline,
                    'Envoyé depuis' => $msg->source_url,
                ],
            ],
            url: route('admin.messages.show', $msg),
            button: 'Voir la demande',
            body: $msg->message,
            replyEmail: $msg->email,
            replyName: $msg->name,
            replyPhone: $msg->phone,
        ));
    }

    public static function newsletter(NewsletterSubscriber $sub, bool $subscribed): void
    {
        self::send([self::NEWSLETTER_EMAIL], new VisitorRequestMail(
            subjectLine: ($subscribed ? 'Nouvelle inscription à la newsletter : ' : 'Désinscription de la newsletter : ') . $sub->email,
            heading: $subscribed ? 'Nouvelle inscription à la newsletter' : 'Désinscription de la newsletter',
            groups: ['Abonné' => ['E-mail' => $sub->email, 'Formulaire' => ['footer' => 'Pied de page', 'analyses' => 'Page Analyses'][$sub->source] ?? $sub->source]],
            url: route('admin.newsletter.index'),
            button: 'Voir les abonnés',
            intro: $subscribed ? "Une nouvelle personne s'est abonnée à la newsletter BOMOKO." : 'Cette personne ne recevra plus la newsletter BOMOKO.',
        ));
    }

    public static function testMail(): VisitorRequestMail
    {
        return new VisitorRequestMail(
            subjectLine: "E-mail d'essai",
            heading: 'Les notifications fonctionnent',
            groups: [],
            url: route('admin.dashboard'),
            button: 'Ouvrir le tableau de bord',
            intro: 'Cet essai confirme que le site BOMOKO peut vous écrire. Les demandes de contact arrivent chez tous les administrateurs ; les mouvements de la newsletter, uniquement sur ' . self::NEWSLETTER_EMAIL . '.',
        );
    }

    /** Un e-mail par destinataire : une adresse refusée n'empêche pas les autres d'être prévenus. */
    private static function send(array $recipients, VisitorRequestMail $mail): void
    {
        defer(function () use ($recipients, $mail) {
            foreach ($recipients as $to) {
                try {
                    Mail::to($to)->send(clone $mail);
                } catch (\Throwable $e) {
                    Log::error("Notification non envoyée à {$to} : " . $e->getMessage());
                }
            }
        });
    }
}
