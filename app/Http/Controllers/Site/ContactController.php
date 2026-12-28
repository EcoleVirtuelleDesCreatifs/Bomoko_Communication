<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Support\AdminNotifier;
use App\Support\VisitorNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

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
            'deadline' => 'nullable|string|max:60',
            'message' => 'required|string|min:5|max:5000',
            'name' => 'required|string|max:120',
            'organization' => 'nullable|string|max:160',
            'email' => 'required|email:rfc|max:160',
            'phone' => 'nullable|string|max:40',
            'consent' => 'accepted',
            'source_url' => 'nullable|url|max:255',
        ], [], is_english() ? ['consent' => 'consent to be contacted'] : [
            'message' => 'description du besoin', 'name' => 'nom', 'email' => 'e-mail', 'consent' => 'accord de recontact',
        ]);
        unset($data['consent']);
        $msg = ContactMessage::create($data);

        AdminNotifier::contact($msg);
        VisitorNotifier::contact($msg, $request);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Merci, message reçu.']);
        }
        return back()->with('status', 'Merci, message reçu. Un membre de l\'équipe revient vers vous très vite.');
    }

    /** Rendez-vous : le visiteur propose un créneau, l'équipe le confirme (page Contact). */
    public function meeting(Request $request)
    {
        $done = "Merci, votre créneau nous est bien parvenu. Nous vous confirmons le rendez-vous par e-mail.";
        if ($request->filled('website')) {
            return response()->json(['message' => $done]);
        }
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:' . today()->addDays(ContactMessage::MEETING_MAX_DAYS)->toDateString(),
                fn ($attr, $value, $fail) => rescue(fn () => Carbon::parse($value)->isWeekend(), false, false) ? $fail('Nous recevons du lundi au vendredi : choisissez un autre jour.') : null],
            'time' => ['required', Rule::in(ContactMessage::MEETING_TIMES)],
            'meeting_mode' => ['required', Rule::in(array_keys(ContactMessage::MEETING_MODES))],
            'message' => 'nullable|string|max:2000',
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:160',
            'phone' => 'nullable|string|max:40',
            'consent' => 'accepted',
            'source_url' => 'nullable|url|max:255',
        ], [], is_english() ? ['meeting_mode' => 'meeting place', 'consent' => 'consent to be contacted'] : ['time' => 'heure', 'meeting_mode' => 'lieu du rendez-vous', 'message' => 'sujet', 'name' => 'nom', 'email' => 'e-mail', 'consent' => 'accord de recontact']);
        $msg = ContactMessage::create([
            'meeting_at' => $data['date'] . ' ' . $data['time'] . ':00',
            'message' => ($data['message'] ?? null) ?: 'Demande de rendez-vous de 30 minutes.',
        ] + collect($data)->only(['meeting_mode', 'name', 'email', 'phone', 'source_url'])->all());

        AdminNotifier::contact($msg);
        VisitorNotifier::contact($msg, $request);

        return $request->expectsJson() ? response()->json(['message' => $done]) : back()->with('status', $done);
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
