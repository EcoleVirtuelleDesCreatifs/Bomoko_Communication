<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Support\AdminNotifier;
use App\Support\VisitorNotifier;
use Illuminate\Http\Request;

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

        AdminNotifier::contact($msg);
        VisitorNotifier::contact($msg, $request);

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
        if (!$already) {
            AdminNotifier::newsletter($sub, true);
            VisitorNotifier::subscribed($sub, $request);
        }
        $message = $already ? 'Vous êtes déjà inscrit·e, merci !' : 'Merci, inscription confirmée.';
        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    /** Page de confirmation : certaines messageries ouvrent les liens toutes seules, l'ouverture ne doit désinscrire personne. */
    public function confirmUnsubscribe(string $token)
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        return $this->unsubscribePage($sub->status === 'unsubscribed', $token);
    }

    public function unsubscribe(string $token)
    {
        $sub = NewsletterSubscriber::where('token', $token)->firstOrFail();
        if ($sub->status !== 'unsubscribed') {     // un second clic sur le lien ne renvoie pas d'e-mail
            $sub->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
            AdminNotifier::newsletter($sub, false);
        }
        return $this->unsubscribePage(true, $token);
    }

    private function unsubscribePage(bool $done, string $token)
    {
        $seo = $done ? ['Désinscription confirmée', 'Votre adresse a été retirée de la newsletter BOMOKO.'] : ['Se désinscrire de la newsletter', 'Confirmez votre désinscription de la newsletter BOMOKO.'];
        return response()->view('pages.unsubscribed', ['done' => $done, 'token' => $token, 'seo' => \App\Support\Seo\SeoMeta::make(...$seo)->crumbs([['Newsletter', null]])]);
    }
}
