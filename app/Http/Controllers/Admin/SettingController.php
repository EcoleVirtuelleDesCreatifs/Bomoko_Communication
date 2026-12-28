<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\AdminNotifier;
use App\Support\ImageUploader;
use App\Support\Presence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::all_cached()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => 'required|string|max:80',
            'site_description' => 'required|string|max:300',
            'title_suffix' => 'nullable|string|max:40',
            'phone_display' => 'nullable|string|max:40', 'phone_tel' => 'nullable|string|max:30', 'whatsapp' => 'nullable|string|max:30',
            'email' => 'required|email', 'email_presse' => 'nullable|email', 'email_rh' => 'nullable|email', 'notify_email' => 'nullable|email',
            'address' => 'nullable|string|max:160', 'city' => 'nullable|string|max:120', 'opening_hours' => 'nullable|string|max:120',
            'geo_lat' => 'nullable|numeric|between:-90,90', 'geo_lng' => 'nullable|numeric|between:-180,180',
            'linkedin' => 'nullable|url', 'facebook' => 'nullable|url', 'x' => 'nullable|url', 'instagram' => 'nullable|url', 'youtube' => 'nullable|url',
            'booking_url' => 'nullable|url',
            'countries' => 'nullable|string|max:1500',
            'ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]+$/'],
            'gsc_verification' => 'nullable|string|max:120', 'bing_verification' => 'nullable|string|max:120',
            'legal_form' => 'nullable|string|max:80', 'idu' => 'nullable|string|max:60', 'artci_ref' => 'nullable|string|max:120', 'legal_address' => 'nullable|string|max:200', 'capital' => 'nullable|string|max:40', 'rccm' => 'nullable|string|max:60', 'ncc' => 'nullable|string|max:60',
            'publication_director' => 'nullable|string|max:160', 'host_info' => 'nullable|string|max:255',
            'head_scripts' => 'nullable|string|max:5000',
            'og_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'kit_file' => 'nullable|file|mimes:pdf|max:20480',
        ], ['ga4_id.regex' => 'Identifiant GA4 attendu au format G-XXXXXXX.'], ['og_file' => 'image de partage', 'kit_file' => 'kit média']);

        if ($request->hasFile('og_file')) {
            $data['default_og_image'] = ImageUploader::store($request->file('og_file'), 'seo', 1200)['path'];
        }
        if ($request->hasFile('kit_file')) {
            $dir = public_path('uploads/documents');
            is_dir($dir) || mkdir($dir, 0755, true);
            $request->file('kit_file')->move($dir, 'kit-media-bomoko.pdf');
            $data['kit_media'] = 'uploads/documents/kit-media-bomoko.pdf';
        }
        if ($request->boolean('remove_kit')) {
            $data['kit_media'] = '';
        }
        unset($data['og_file'], $data['kit_file']);
        // Si le champ GSC contient la balise complète, n'en garder que le code
        if (!empty($data['gsc_verification']) && preg_match('/content="([^"]+)"/', $data['gsc_verification'], $m)) {
            $data['gsc_verification'] = $m[1];
        }
        if (isset($data['countries'])) {
            $list = Presence::parse($data['countries']);
            $data['countries'] = $list === Presence::DEFAULTS ? '' : implode("\n", $list);
        }
        Setting::put(array_map(fn ($v) => $v ?? '', $data));
        \Illuminate\Support\Facades\Cache::forget('seo.sitemap');
        return back()->with('status', 'Paramètres enregistrés.');
    }

    /** E-mail d'essai à l'adresse de réception des demandes. */
    public function testMail()
    {
        $to = AdminNotifier::recipients()[0];
        if (in_array(config('mail.default'), ['log', 'array'])) {
            return back()->with('problem', 'Aucun e-mail ne part du site : la messagerie n\'est pas configurée (MAIL_MAILER=' . config('mail.default') . ' dans le fichier .env).');
        }
        try {
            Mail::to($to)->send(AdminNotifier::testMail());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('problem', "L'envoi à {$to} a échoué. Vérifiez les réglages MAIL_… du fichier .env ; le détail est dans le journal du site.");
        }
        return back()->with('status', "E-mail d'essai envoyé à {$to}. S'il n'arrive pas dans quelques minutes, regardez dans les indésirables.");
    }
}
