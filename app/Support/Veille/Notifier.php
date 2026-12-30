<?php

namespace App\Support\Veille;

use App\Models\RadarNotification;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Envois internes : chaque événement part une seule fois par destinataire ; un échec est retenté, cinq fois au plus. */
class Notifier
{
    public const TRIES = 5;

    public static function possible(): bool
    {
        return Config::enabled() && (!in_array(config('mail.default'), ['log', 'array'], true) || app()->runningUnitTests());
    }

    /**
     * @param Collection $items objets concernés
     * @param callable $key clé stable d'un objet pour cet événement (sans le destinataire)
     * @param callable $mail reçoit les objets à annoncer à ce destinataire, rend l'e-mail
     * @param ?array<int, string> $to destinataires ; par défaut ceux des réglages
     * @return Collection objets traités : partis partout, ou essais épuisés
     */
    public static function send(string $event, Collection $items, callable $key, callable $mail, ?array $to = null): Collection
    {
        if ($items->isEmpty() || !self::possible()) {
            return collect();
        }
        $open = [];
        foreach ($to ?? Config::emails() as $address) {
            $name = fn ($i) => Str::limit("{$event}|" . $key($i) . "|{$address}", 187, '');
            $log = RadarNotification::whereIn('key', $items->map($name))->get()->keyBy('key');
            $due = $items->filter(fn ($i) => !($n = $log[$name($i)] ?? null) || ($n->status !== 'sent' && $n->attempts < self::TRIES))->values();
            if ($due->isEmpty()) {
                continue;
            }
            $ids = $due->map(fn ($i) => tap(RadarNotification::firstOrNew(['key' => $name($i)]), fn ($n) => $n->fill(['event' => $event, 'tender_id' => $i instanceof \App\Models\Tender ? $i->id : null, 'recipient' => $address, 'status' => 'pending', 'attempts' => $n->attempts + 1])->save())->id);
            try {
                /** @var Mailable $message */
                $message = $mail($due);
                Mail::to($address)->send($message);
                RadarNotification::whereIn('id', $ids)->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
            } catch (\Throwable $e) {
                Log::error("Radar, envoi « {$event} » à {$address} : " . $e->getMessage());
                RadarNotification::whereIn('id', $ids)->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 240)]);
                foreach ($due as $i) {
                    if ((RadarNotification::firstWhere('key', $name($i))->attempts ?? 0) < self::TRIES) {
                        $open[$i->getKey()] = true;
                    }
                }
            }
        }
        return $items->reject(fn ($i) => isset($open[$i->getKey()]))->values();
    }
}
