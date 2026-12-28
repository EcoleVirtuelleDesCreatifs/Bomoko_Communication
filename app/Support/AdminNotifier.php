<?php

namespace App\Support;

use App\Mail\VisitorRequestMail;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient BOMOKO, par e-mail, de chaque demande envoyée par un visiteur.
 * L'envoi se fait après la réponse au visiteur : une messagerie lente ou en panne ne bloque jamais le site.
 */
class AdminNotifier
{
    /** Une seule adresse : « E-mail de réception des demandes » des paramètres. Les comptes administrateurs ne reçoivent rien. */
    public static function recipients(): array
    {
        return [strtolower(trim(setting('notify_email') ?: Setting::DEFAULTS['notify_email']))];
    }

    public static function contact(ContactMessage $msg): void
    {
        self::send(self::recipients(), new VisitorRequestMail(
            subjectLine: ($msg->meeting_at ? 'Demande de rendez-vous de ' : 'Nouvelle demande de ') . $msg->name,
            heading: $msg->meeting_at ? 'Rendez-vous à confirmer' : 'Nouvelle demande de contact',
            groups: [
                'Rendez-vous' => ['Créneau proposé' => $msg->meetingLabel()],
                'Coordonnées' => [
                    'Nom' => $msg->name,
                    'Structure' => $msg->organization,
                    'Profil' => $msg->structureLabel(),
                    'E-mail' => $msg->email,
                    'Téléphone' => $msg->phone,
                    'Langue' => is_english() ? 'Anglais (formulaire en version anglaise)' : null,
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
        self::send(self::recipients(), new VisitorRequestMail(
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
            intro: 'Cet essai confirme que le site BOMOKO peut vous écrire. Les demandes de contact et les mouvements de la newsletter arrivent uniquement sur ' . self::recipients()[0] . '.',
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
