<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterWelcome;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Debate;
use App\Models\Subscriber;
use App\Support\Advertising;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FormController extends Controller
{
    public const SUBJECTS = [
        'redaction' => 'Écrire à la rédaction',
        'publicite' => 'Publicité et kit média',
        'agenda' => 'Proposer un événement',
        'reponse' => 'Droit de réponse',
        'autre' => 'Autre demande',
    ];

    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc,dns|max:160',
            'subject' => 'required|in:'.implode(',', array_keys(self::SUBJECTS)),
            'message' => 'required|string|min:20|max:5000',
            'consent' => 'accepted',
        ], [
            'name.required' => 'Indiquez votre nom.',
            'email.required' => 'Saisissez une adresse e-mail valide, par exemple nom@domaine.com.',
            'email.email' => 'Saisissez une adresse e-mail valide, par exemple nom@domaine.com.',
            'subject.required' => 'Choisissez l’objet de votre message.',
            'message.required' => 'Votre message doit contenir au moins 20 caractères.',
            'message.min' => 'Votre message doit contenir au moins 20 caractères.',
            'consent.accepted' => 'Cochez cette case pour envoyer votre message.',
        ]);

        ContactMessage::create($data);

        return back()->with('success', 'Message envoyé à « '.self::SUBJECTS[$data['subject']].' ». Nous vous répondrons à '.$data['email'].'.');
    }

    public function newsletter(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:160']);

        $subscriber = Subscriber::updateOrCreate(
            ['email' => $data['email']],
            ['status' => 'actif']
        );

        if ($subscriber->wasRecentlyCreated || $subscriber->wasChanged('status')) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterWelcome($subscriber));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('newsletter', 'Votre inscription est enregistrée. Vous recevrez les prochaines éditions publiées par la rédaction.');
    }

    public function unsubscribe(Request $request)
    {
        $subscriber = Subscriber::where('email', $request->query('email'))->first();
        $subscriber?->update(['status' => 'desinscrit']);

        return response()->view('unsubscribed', ['email' => $request->query('email')]);
    }

    public function comment(Request $request, Article $article)
    {
        abort_unless(Article::published()->whereKey($article->id)->exists(), 404);
        // Honeypot anti-spam : un humain ne remplit jamais ce champ
        if ($request->filled('website')) {
            return back();
        }

        $data = $request->validate([
            'author' => 'required|string|min:2|max:120',
            'email' => 'required|email:rfc|max:160',
            'text' => 'required|string|min:10|max:2000',
        ], [
            'author.required' => 'Indiquez votre nom ou pseudo.',
            'author.min' => 'Indiquez votre nom ou pseudo.',
            'email.required' => 'Saisissez une adresse e-mail valide.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'text.required' => 'Votre commentaire doit contenir au moins 10 caractères.',
            'text.min' => 'Votre commentaire doit contenir au moins 10 caractères.',
        ]);

        $settings = json_decode(DB::table('admin_data')->where('key', 'settings')->value('value') ?? 'null', true);
        $moderation = $settings['moderation'] ?? true;

        $article->comments()->create($data + ['status' => $moderation ? 'attente' : 'approuve']);

        return back()->with('success', $moderation
            ? 'Commentaire envoyé : il apparaîtra après validation par la rédaction.'
            : 'Commentaire publié. Merci pour votre contribution !');
    }

    /** Choix du visiteur pour le débat affiché : demandé après affichage, jamais mis en cache. */
    public function myVote(Request $request, Debate $debate)
    {
        $token = $request->cookie('aq-voter') ?: ($request->hasSession() ? $request->session()->get('debate_voter') : null);
        $side = is_string($token) && Str::isUuid($token)
            ? DB::table('debate_votes')->where('debate_id', $debate->id)->where('voter_hash', hash('sha256', $token))->value('side')
            : null;

        return response()->json(['side' => $side, 'pour' => $debate->votes_pour, 'contre' => $debate->votes_contre]);
    }

    /** Démarre la session et dépose le cookie XSRF-TOKEN avant un premier envoi de formulaire. */
    public function csrf(Request $request)
    {
        // le middleware de session et la vérification CSRF déposent les cookies sur cette réponse
        $request->session()->token();

        return response()->noContent();
    }

    public function vote(Request $request, Debate $debate)
    {
        $data = $request->validate(['side' => 'required|in:pour,contre']);
        $token = $request->cookie('aq-voter') ?: $request->session()->get('debate_voter');
        if (! is_string($token) || ! Str::isUuid($token)) {
            $token = (string) Str::uuid();
        }
        $request->session()->put('debate_voter', $token);
        $voted = DB::transaction(function () use ($debate, $data, $token) {
            $current = Debate::whereKey($debate->id)->lockForUpdate()->firstOrFail();
            $today = now()->toDateString();
            abort_if(($current->start_date && $current->start_date->toDateString() > $today)
                || ($current->end_date && $current->end_date->toDateString() < $today), 422, 'Ce débat est fermé.');
            $inserted = DB::table('debate_votes')->insertOrIgnore([
                'debate_id' => $current->id, 'voter_hash' => hash('sha256', $token), 'side' => $data['side'], 'created_at' => now(),
            ]);
            if ($inserted) {
                $current->increment('votes_'.$data['side']);
            }

            return (bool) $inserted;
        });
        $debate->refresh();

        return response()->json([
            'pour' => $debate->votes_pour, 'contre' => $debate->votes_contre, 'recorded' => $voted,
            'side' => DB::table('debate_votes')->where('debate_id', $debate->id)->where('voter_hash', hash('sha256', $token))->value('side'),
        ])->cookie('aq-voter', $token, 525600, '/', null, $request->isSecure(), true, false, 'lax');
    }

    public function adEvent(Request $request)
    {
        $data = $request->validate([
            'ad' => 'required|string|max:60',
            'slot' => 'required|string|max:60',
            'type' => 'required|in:imp,clk',
        ]);

        $campaign = collect(Advertising::active())->first(fn ($ad) => (string) $ad['id'] === $data['ad'] && $ad['slot'] === $data['slot']);
        abort_unless($campaign, 422, 'Campagne inactive ou emplacement invalide.');
        $col = $data['type'] === 'imp' ? 'impressions' : 'clicks';
        DB::table('ad_metrics')->insertOrIgnore(['ad_key' => $data['ad'], 'created_at' => now(), 'updated_at' => now()]);
        DB::table('ad_metrics')->where('ad_key', $data['ad'])->increment($col);

        return response()->noContent();
    }

    public function flashEvent(Request $request)
    {
        $data = $request->validate([
            'flash' => 'required|string|max:80',
            'type' => 'required|in:imp,clk',
        ]);

        $flashRaw = json_decode(DB::table('admin_data')->where('key', 'flash')->value('value') ?? '', true);
        $today = now()->toDateString();
        $live = collect(is_array($flashRaw) ? $flashRaw : [])->contains(fn ($f) => (string) ($f['id'] ?? '') === $data['flash']
            && ($f['active'] ?? true)
            && (empty($f['start']) || $f['start'] <= $today)
            && (empty($f['end']) || $f['end'] >= $today));
        // flash inconnu ou retiré (page en cache, flash automatique) : rien à compter, sans erreur côté navigateur
        if (! $live) {
            return response()->noContent();
        }
        $col = $data['type'] === 'imp' ? 'impressions' : 'clicks';
        DB::table('flash_metrics')->insertOrIgnore(['flash_key' => $data['flash'], 'created_at' => now(), 'updated_at' => now()]);
        DB::table('flash_metrics')->where('flash_key', $data['flash'])->increment($col);

        return response()->noContent();
    }
}
