<?php

use App\Support\AdminNotifier;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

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
