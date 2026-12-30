<?php

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\AdminNotifier;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bomoko:test-mail', function () {
    $mailer = config('mail.default');
    if (in_array($mailer, ['log', 'array'])) {
        $this->error("MAIL_MAILER={$mailer} : aucun e-mail n'est réellement envoyé. Mettez MAIL_MAILER=smtp dans .env, puis php artisan config:cache.");
        return 1;
    }
    $failed = 0;
    foreach (AdminNotifier::recipients() as $to) {
        try {
            Mail::to($to)->send(AdminNotifier::testMail());
            $this->info("Accepté pour {$to}");
        } catch (\Throwable $e) {
            $failed++;
            $this->error("Échec pour {$to} : " . $e->getMessage());
        }
    }
    return $failed ? 1 : 0;
})->purpose('Envoie un e-mail d\'essai aux destinataires des notifications');

Artisan::command('bomoko:admin {email=bilebossombra@bomoko-africa.com} {nom=Bilé Bossombra} {--reinitialiser : Nouveau mot de passe si le compte existe déjà}', function () {
    $email = strtolower(trim($this->argument('email')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error("Adresse e-mail invalide : {$email}");
        return 1;
    }
    $user = User::firstOrNew(['email' => $email]);
    if ($user->exists && !$this->option('reinitialiser')) {
        $this->error("Le compte {$email} existe déjà : rien n'a été modifié. Ajoutez --reinitialiser pour lui donner un nouveau mot de passe et les droits d'administrateur.");
        return 1;
    }
    $password = Str::password(14, symbols: false);      // affiché une seule fois, jamais enregistré en clair
    $user->fill(['name' => $user->name ?: $this->argument('nom'), 'password' => $password, 'role' => 'admin', 'is_active' => true])->save();
    $this->info("Compte administrateur : {$email}");
    $this->info("Mot de passe provisoire : {$password}");
    $this->line('Connexion : ' . route('admin.login') . ' puis Mon profil pour changer le mot de passe.');
})->purpose('Crée un administrateur avec un mot de passe provisoire');

Artisan::command('bomoko:nettoyer', function () {
    // 1. Contenus de démonstration, reconnaissables sans ambiguïté
    $n = TeamMember::where('name', '[Prénom Nom]')->delete();
    $this->info("Fiches d'équipe de démonstration supprimées : {$n}");
    foreach (['phone_display', 'phone_tel', 'whatsapp'] as $key) {
        if (str_contains((string) Setting::find($key)?->value, 'XX')) {
            Setting::put([$key => '']);
            $this->info("Numéro d'exemple retiré des paramètres : {$key}");
        }
    }
    Cache::memo()->forget('settings.all');      // les anciennes valeurs d'exemple y restaient

    // 2. Essais : seul un humain peut les distinguer des vraies demandes
    $pick = function (string $label, $rows, array $head, callable $line, string $model) {
        if ($rows->isEmpty()) {
            $this->line("{$label} : aucune.");
            return;
        }
        $this->newLine();
        $this->line("{$label} :");
        $this->table($head, $rows->map($line)->all());
        $answer = strtolower(trim((string) $this->ask('Numéros à supprimer, séparés par des virgules (« tout » pour tout, Entrée pour ne rien supprimer)')));
        $ids = $answer === 'tout' ? $rows->pluck('id') : $rows->pluck('id')->intersect(array_map('intval', explode(',', $answer)));
        if ($ids->isEmpty()) {
            $this->line('Rien de supprimé.');
        } elseif ($this->confirm('Supprimer définitivement ' . $ids->count() . ' ligne(s) : n° ' . $ids->implode(', ') . ' ?')) {
            $model::whereIn('id', $ids)->delete();
            $this->info('Supprimé : ' . $ids->count());
        }
    };
    $pick('Demandes de contact', ContactMessage::orderBy('id')->get(), ['N°', 'Date', 'Nom', 'E-mail', 'Message'],
        fn ($m) => [$m->id, $m->created_at?->format('d/m/Y H:i'), $m->name, $m->email, Str::limit(Str::squish($m->message), 50)], ContactMessage::class);
    $pick('Inscriptions à la newsletter', NewsletterSubscriber::orderBy('id')->get(), ['N°', 'Date', 'E-mail', 'Statut'],
        fn ($s) => [$s->id, $s->created_at?->format('d/m/Y H:i'), $s->email, $s->status === 'active' ? 'Inscrit' : 'Désinscrit'], NewsletterSubscriber::class);

    // 3. Statistiques de la période d'essai
    $views = DB::table('page_views')->count();
    $lost = DB::table('not_found_logs')->count();
    if (($views || $lost) && $this->confirm("Remettre à zéro les statistiques de visite ({$views} pages vues) et le journal des erreurs 404 ({$lost}) ?")) {
        DB::table('page_views')->delete();
        DB::table('not_found_logs')->delete();
        DB::table('articles')->update(['views' => 0]);
        $this->info('Statistiques remises à zéro.');
    }
})->purpose('Supprime les contenus de démonstration, puis les données d\'essai que vous choisissez');

Artisan::command('bomoko:traduire', function () {
    // Prépare chaque page anglaise du plan du site : les textes sans traduction sont relevés, puis traduits si DeepL est activé
    preg_match_all('~<loc>([^<]+/en(?:/[^<]*)?)</loc>~', app(\App\Http\Controllers\Site\SeoController::class)->sitemap()->getContent(), $m);
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $failed = 0;
    foreach ($m[1] as $url) {
        $request = \Illuminate\Http\Request::create($url);
        $response = $kernel->handle($request);
        if ($response->getStatusCode() !== 200) {
            $failed++;
            $this->error("{$response->getStatusCode()} {$url}");
        }
        $kernel->terminate($request, $response);
    }
    while (\App\Support\I18n\DeepL::pending(100)) {
        $this->line('Traduction automatique en cours…');
    }
    $left = \App\Models\Translation::whereIn('status', ['missing', 'review'])->count();
    $this->info(count($m[1]) . " pages anglaises contrôlées. Textes à traduire : {$left}.");
    return $failed ? 1 : 0;
})->purpose('Contrôle les pages anglaises et relève les textes à traduire');

Artisan::command('bomoko:veille {--maintenant : Lancer sans attendre le jour prévu}', function () {
    if (!$this->option('maintenant') && !\App\Support\Veille\Runner::due() && !\App\Support\Veille\Runner::searchDue() && !\App\Support\Veille\Runner::current()) {
        $this->line('Rien à faire : prochain envoi le ' . \App\Support\Veille\Runner::next()->format('d/m/Y à H:i') . '.');
        return 0;
    }
    $run = \App\Support\Veille\Runner::all($this->option('maintenant') || \App\Support\Veille\Runner::due() ? 'auto' : 'search');
    $this->info("{$run->found} avis ouverts lus, {$run->created} nouveaux, {$run->failed} source(s) en erreur. {$run->message}");
    return 0;
})->purpose("Cherche les appels d'offres si le délai est passé, et envoie la liste le jour prévu");

Artisan::command('bomoko:veille-sources {pays? : Code du pays, par exemple SN}', function () {
    $bad = 0;
    $sources = \App\Models\TenderSource::where('is_active', true)->whereNotIn('type', ['manual', 'internal'])->when($this->argument('pays'), fn ($q, $c) => $q->where('country', strtoupper($c)))->orderBy('position')->get();
    foreach ($sources as $s) {
        [$found, $new] = \App\Support\Veille\Runner::read($s);
        $bad += in_array($s->last_status, ['error', 'blind', 'restricted', 'odd'], true) ? 1 : 0;
        $this->line(sprintf('%-18s %-46s %4d avis, %d nouveaux. %s', $s->state()[0], Str::limit($s->name, 44), $found, $new, $s->last_message));
    }
    $this->info("{$sources->count()} source(s) lue(s), {$bad} à revoir. Aucun e-mail envoyé.");
    return 0;
})->purpose('Lit chaque source du radar et affiche son état, sans envoyer d\'e-mail');

Schedule::command('bomoko:veille')->hourly()->withoutOverlapping(60);
