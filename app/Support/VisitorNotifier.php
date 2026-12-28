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
        $en = is_english();
        $copy = !self::hasLink(implode(' ', [$msg->message, $msg->name, $msg->organization, $msg->phone, $msg->expertise, $msg->budget, $msg->deadline]));
        self::send($msg->email, $request, new VisitorCopyMail(
            subjectLine: $en ? 'BOMOKO has received your request' : 'BOMOKO a bien reçu votre demande',
            heading: $en ? 'We have received your request' : 'Nous avons bien reçu votre demande',
            greeting: ($en ? 'Hello' : 'Bonjour') . ($copy ? " {$msg->name}," : ','),
            intro: $en ? 'Thank you for your trust. A member of our team will get back to you very soon.' . ($copy ? ' Here is a copy of your request.' : '')
                : "Merci de votre confiance. Un membre de l'équipe revient vers vous très vite." . ($copy ? ' Voici la copie de votre demande.' : ''),
            body: $copy ? $msg->message : null,
            rows: !$copy ? [] : ($en ? [
                'Proposed slot (to be confirmed)' => $msg->meetingLabelEnglish(),
                'Organisation' => $msg->organization, 'Profile' => en_text($msg->structureLabel()), 'Phone' => $msg->phone,
                'Expertise' => en_text($msg->expertise), 'Budget' => en_text($msg->budget), 'Timeline' => en_text($msg->deadline),
            ] : [
                'Créneau proposé (à confirmer)' => $msg->meetingLabel(),
                'Structure' => $msg->organization, 'Profil' => $msg->structureLabel(), 'Téléphone' => $msg->phone,
                'Expertise' => $msg->expertise, 'Budget' => $msg->budget, 'Échéance' => $msg->deadline,
            ]),
            closing: $en ? 'Anything to add? Simply reply to this email.' : 'Une précision à ajouter ? Répondez simplement à cet e-mail.',
            footer: $en ? "You are receiving this email because your address was entered in the site's contact form. If this was not you, please ignore it."
                : "Vous recevez cet e-mail parce que votre adresse a été saisie dans le formulaire de contact du site. Si ce n'était pas vous, ignorez-le.",
            english: $en,
        ));
    }

    public static function subscribed(NewsletterSubscriber $sub, Request $request): void
    {
        $en = is_english();
        self::send($sub->email, $request, $en ? new VisitorCopyMail(
            subjectLine: 'Your subscription to the BOMOKO newsletter',
            heading: 'Your subscription is confirmed',
            greeting: 'Hello,',
            intro: "You will now receive the BOMOKO newsletter at {$sub->email}.",
            closing: 'In the meantime, discover our insights on institutional communication in Africa.',
            buttons: [['Read our insights', english_url(route('analyses.index'))]],
            footer: 'You are receiving this email because your address was subscribed to the newsletter. If this was not you, or if you change your mind:',
            unsubscribeUrl: english_url(route('newsletter.unsubscribe', $sub->token)),
            english: true,
        ) : new VisitorCopyMail(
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
