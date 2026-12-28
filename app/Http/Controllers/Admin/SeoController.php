<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\NotFoundLog;
use App\Models\SeoPage;
use App\Support\Seo\SeoAnalyzer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function index()
    {
        $pages = SeoPage::orderBy('id')->get()->map(function ($p) {
            $p->analysis = SeoAnalyzer::page($p);
            return $p;
        });
        return view('admin.seo.index', compact('pages'));
    }

    public function edit(SeoPage $seoPage)
    {
        return view('admin.seo.edit', ['page' => $seoPage]);
    }

    public function update(Request $request, SeoPage $seoPage)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:90',
            'description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:80',
            'og_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'sitemap_priority' => 'required|numeric|between:0,1',
            'changefreq' => 'required|in:always,hourly,daily,weekly,monthly,yearly,never',
        ], [], ['og_image_file' => 'image de partage']);
        if ($request->hasFile('og_image_file')) {
            $data['og_image'] = \App\Support\ImageUploader::store($request->file('og_image_file'), 'seo', 1200)['path'];
        }
        unset($data['og_image_file']);
        $data['noindex'] = $request->boolean('noindex');
        $seoPage->update($data);
        return redirect()->route('admin.seo.index')->with('status', 'Référencement de la page « ' . $seoPage->label . ' » enregistré.');
    }

    /** Audit global : pages fixes + analyses, doublons de titres et de descriptions. */
    public function audit()
    {
        $rows = collect();
        foreach (SeoPage::all() as $p) {
            $a = SeoAnalyzer::page($p);
            $rows->push(['type' => 'Page', 'label' => $p->label, 'url' => url($p->path), 'edit' => route('admin.seo.edit', $p), 'title' => $p->title, 'description' => $p->description, 'noindex' => $p->noindex] + $a);
        }
        foreach (Article::with('category')->get() as $art) {
            $a = $art->seoScore();
            $rows->push(['type' => $art->status === 'published' ? 'Analyse' : 'Brouillon', 'label' => $art->title, 'url' => $art->url(), 'edit' => route('admin.articles.edit', $art), 'title' => $art->metaTitle(), 'description' => $art->metaDescription(), 'noindex' => $art->noindex] + $a);
        }
        $dupTitles = $rows->groupBy(fn ($r) => mb_strtolower(trim((string) $r['title'])))->filter(fn ($g, $k) => $k !== '' && $g->count() > 1);
        $dupDesc = $rows->groupBy(fn ($r) => mb_strtolower(trim((string) $r['description'])))->filter(fn ($g, $k) => $k !== '' && $g->count() > 1);
        $rows = $rows->sortBy('score')->values();
        $tech = [
            ['HTTPS (APP_URL)', str_starts_with(config('app.url'), 'https://'), config('app.url')],
            ['Mode production (APP_ENV)', app()->environment('production'), app()->environment('production') ? 'OK' : app()->environment() . ' : mettre APP_ENV=production dans .env'],
            ['Mode débogage désactivé', !config('app.debug'), config('app.debug') ? 'APP_DEBUG=true' : 'OK'],
            ['Envoi des e-mails', !in_array(config('mail.default'), ['log', 'array']), in_array(config('mail.default'), ['log', 'array']) ? 'aucun e-mail ne part : MAIL_MAILER à régler dans .env' : config('mail.default') . ' ; essai possible dans Paramètres'],
            ['Mentions légales', !\App\Models\Setting::missingLegal(), \App\Models\Setting::missingLegal() ? 'à renseigner : ' . implode(', ', \App\Models\Setting::missingLegal()) : 'complètes'],
            ['Google Search Console vérifiée', (bool) setting('gsc_verification'), setting('gsc_verification') ? 'balise présente' : 'à renseigner dans Paramètres'],
            ['Google Analytics 4', (bool) setting('ga4_id'), setting('ga4_id') ?: 'à renseigner dans Paramètres'],
            ['Téléphone renseigné', has_phone(), has_phone() ? (setting('phone_display') ?: setting('phone_tel')) : 'à renseigner dans Paramètres'],
            ['Réseaux sociaux (sameAs)', (bool) (setting('linkedin') || setting('facebook')), (setting('linkedin') || setting('facebook')) ? 'renforce la fiche d\'entreprise dans Google' : 'LinkedIn ou Facebook à renseigner dans Paramètres'],
        ];
        return view('admin.seo.audit', compact('rows', 'dupTitles', 'dupDesc', 'tech'));
    }

    public function notFound()
    {
        return view('admin.seo.not-found', ['logs' => NotFoundLog::orderByDesc('hits')->paginate(50)]);
    }

    public function destroyNotFound(NotFoundLog $log)
    {
        $log->delete();
        return back()->with('status', 'Entrée supprimée.');
    }

    public function clearCache()
    {
        Cache::forget('seo.sitemap');
        Cache::forget('site.home_clients');
        Cache::forget('site.reference_total');
        app(\App\Support\I18n\Translator::class)->forget();
        Cache::memo()->forget('settings.all');
        Cache::forget('redirects.map');
        try {
            Artisan::call('view:clear');
        } catch (\Throwable) {
        }
        return back()->with('status', 'Caches vidés : plan du site, paramètres, nombres de références, traductions, redirections et pages.');
    }
}
