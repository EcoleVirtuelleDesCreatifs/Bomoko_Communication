<?php

use App\Models\User;
use App\Support\AdminNotifier;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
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
            Mail::raw('E-mail d\'essai : les notifications du site BOMOKO fonctionnent.', fn ($m) => $m->to($to)->subject('[Site BOMOKO] E-mail d\'essai'));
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
