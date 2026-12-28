<?php

namespace App\Support;

use App\Mail\VisitorCopyMail;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Accusés de réception envoyés au visiteur.
 * L'adresse saisie n'est pas vérifiée : les garde-fous ci-dessous empêchent un robot
 * d'utiliser le site pour écrire à des tiers. La demande, elle, est toujours enregistrée.
 */
class VisitorNotifier
{
    private const MIN_SECONDS = 2;      // un formulaire envoyé plus vite est rempli par un robot
    private const MAX_PER_DAY = 3;      // e-mails par adresse et par jour

    public static function contact(ContactMessage $msg, Request $request): void
    {
        // Avec un lien, le texte peut être de la publicité : on accuse réception sans le recopier
        $copy = !self::hasLink(implode(' ', [$msg->message, $msg->name, $msg->organization, $msg->phone, $msg->expertise, $msg->budget, $msg->deadline]));
        self::send($msg->email, $request, new VisitorCopyMail(
            subjectLine: 'BOMOKO a bien reçu votre demande',
            heading: 'Nous avons bien reçu votre demande',
            greeting: $copy ? "Bonjour {$msg->name}," : 'Bonjour,',
            intro: "Merci de votre confiance. Un membre de l'équipe revient vers vous très vite."
                . ($copy ? ' Voici la copie de votre demande.' : ''),
            body: $copy ? $msg->message : null,
            rows: $copy ? [
                'Créneau proposé (à confirmer)' => $msg->meetingLabel(),
                'Structure' => $msg->organization, 'Profil' => $msg->structureLabel(), 'Téléphone' => $msg->phone,
                'Expertise' => $msg->expertise, 'Budget' => $msg->budget, 'Échéance' => $msg->deadline,
            ] : [],
            closing: 'Une précision à ajouter ? Répondez simplement à cet e-mail.',
            footer: "Vous recevez cet e-mail parce que votre adresse a été saisie dans le formulaire de contact du site. Si ce n'était pas vous, ignorez-le.",
        ));
    }

    public static function subscribed(NewsletterSubscriber $sub, Request $request): void
    {
        self::send($sub->email, $request, new VisitorCopyMail(
            subjectLine: 'Votre inscription à la newsletter BOMOKO',
            heading: 'Votre inscription est confirmée',
            greeting: 'Bonjour,',
            intro: "Vous recevrez désormais la newsletter de BOMOKO à l'adresse {$sub->email}.",
            closing: 'En attendant, découvrez nos analyses sur la communication institutionnelle en Afrique.',
            buttons: [['Lire nos analyses', route('analyses.index')]],
            footer: "Vous recevez cet e-mail parce que votre adresse a été inscrite à la newsletter. Si ce n'était pas vous, ou si vous changez d'avis :",
            unsubscribeUrl: route('newsletter.unsubscribe', $sub->token),
        ));
    }

    private static function send(string $to, Request $request, VisitorCopyMail $mail): void
    {
        $key = 'visitor-mail:' . sha1(strtolower($to));
        if (!self::isHuman($request) || RateLimiter::tooManyAttempts($key, self::MAX_PER_DAY)) {
            return;
        }
        RateLimiter::hit($key, 86400);
        defer(function () use ($to, $mail) {
            try {
                Mail::to($to)->send($mail);
            } catch (\Throwable $e) {
                Log::error('Accusé de réception non envoyé : ' . $e->getMessage());
            }
        });
    }

    /** Le formulaire contient l'heure (chiffrée) de son affichage. */
    private static function isHuman(Request $request): bool
    {
        try {
            $shown = (int) decrypt((string) $request->input('shown_at'));
        } catch (\Throwable) {
            return false;
        }
        return $shown > 0 && now()->timestamp - $shown >= self::MIN_SECONDS;
    }

    private static function hasLink(string $text): bool
    {
        return (bool) preg_match('#https?:|www\.|<a\s|\b[a-z0-9-]+\.(?:com|net|org|info|biz|ru|cn|top|xyz|io|co|shop|site|online|link|ly|me)\b#i', preg_replace('/\S+@\S+/', '', $text));
    }
}
