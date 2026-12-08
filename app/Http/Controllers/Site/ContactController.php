<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        if ($request->filled('website')) {           // pot de miel anti-robots
            return response()->json(['message' => 'Merci, message reçu.']);
        }
        $data = $request->validate([
            'structure_type' => 'nullable|in:' . implode(',', array_keys(ContactMessage::STRUCTURES)),
            'expertise' => 'nullable|string|max:120',
            'budget' => 'nullable|string|max:60',
            'deadline' => 'nullable|string|max:60',
            'message' => 'required|string|min:5|max:5000',
            'name' => 'required|string|max:120',
            'organization' => 'nullable|string|max:160',
            'email' => 'required|email:rfc|max:160',
            'phone' => 'nullable|string|max:40',
            'consent' => 'accepted',
            'source_url' => 'nullable|url|max:255',
        ], [], [
            'message' => 'description du besoin', 'name' => 'nom', 'email' => 'e-mail', 'consent' => 'accord de recontact',
        ]);
        unset($data['consent']);
        $msg = ContactMessage::create($data + ['ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 250)]);

        try {
            $to = setting('notify_email') ?: setting('email');
            Mail::raw(
                "Nouvelle demande reçue sur le site BOMOKO\n\n"
                . "Nom : {$msg->name}\nStructure : {$msg->organization} ({$msg->structureLabel()})\nE-mail : {$msg->email}\nTéléphone : {$msg->phone}\n"
                . "Expertise : {$msg->expertise}\nBudget : {$msg->budget}\nÉchéance : {$msg->deadline}\n\n{$msg->message}\n\n"
                . 'Voir dans le tableau de bord : ' . route('admin.messages.show', $msg),
                fn ($m) => $m->to($to)->replyTo($msg->email, $msg->name)->subject('[Site BOMOKO] Nouvelle demande de ' . $msg->name)
            );
        } catch (\Throwable $e) {
            Log::warning('Notification de contact non envoyée : ' . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Merci, message reçu.']);
        }
        return back()->with('status', 'Merci, message reçu. Un membre de l\'équipe revient vers vous très vite.');
    }

    public function subscribe(Request $request)
    {
        if ($request->filled('website')) {
            return response()->json(['message' => 'Merci, inscription confirmée.']);
        }
        $data = $request->validate(['email' => 'required|email:rfc|max:160', 'source' => 'nullable|string|max:40'], [], ['email' => 'e-mail']);
        $sub = NewsletterSubscriber::firstOrNew(['email' => strtolower($data['email'])]);
        $already = $sub->exists && $sub->status === 'active';
        $sub->fill(['status' => 'active', 'unsubscribed_at' => null, 'source' => $sub->source ?: ($data['source'] ?? null)])->save();
        $message = $already ? 'Vous êtes déjà inscrit·e, merci !' : 'Merci, inscription confirmée.';
        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    public function unsubscribe(string $token)
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $sub->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        return response()->view('pages.unsubscribed', ['seo' => \App\Support\Seo\SeoMeta::make('Désinscription confirmée', 'Votre adresse a été retirée de la newsletter BOMOKO.')->crumbs([['Newsletter', null]])]);
    }
}
