<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'organization', 'structure_type', 'expertise', 'budget', 'deadline',
        'message', 'status', 'notes', 'source_url', 'meeting_at', 'meeting_mode'];

    protected $casts = ['meeting_at' => 'datetime'];

    public const STATUSES = ['new' => 'Nouveau', 'read' => 'Lu', 'in_progress' => 'En cours', 'done' => 'Traité', 'spam' => 'Indésirable'];
    public const STRUCTURES = ['institution' => 'Institution publique', 'bailleur' => 'Bailleur / ONG', 'entreprise' => 'Entreprise', 'decideur' => 'Décideur / personnalité'];

    public const MEETING_MODES = ['visio' => 'En visio', 'bureaux' => 'Dans nos bureaux'];
    /** Débuts de créneau de 30 minutes, du lundi au vendredi, heure d'Abidjan (GMT). */
    public const MEETING_TIMES = ['08:00', '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
    public const MEETING_MAX_DAYS = 60;

    /** Durée annoncée dans la politique de confidentialité : 3 ans après le dernier échange. */
    public const RETENTION_YEARS = 3;

    /** Supprime les demandes expirées, au plus une fois par jour (pas de tâche cron à configurer). */
    public static function purgeExpired(): void
    {
        if (Cache::add('contact.purge', true, now()->addDay())) {
            static::where('updated_at', '<', now()->subYears(self::RETENTION_YEARS))->delete();
        }
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** « lundi 4 janvier 2027 à 10:00 (GMT), en visio », ou null pour une demande sans rendez-vous. */
    public function meetingLabel(): ?string
    {
        return $this->meeting_at ? $this->meeting_at->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm') . ' (GMT), ' . mb_strtolower(self::MEETING_MODES[$this->meeting_mode] ?? '') : null;
    }

    public function meetingLabelEnglish(): ?string
    {
        return $this->meeting_at ? $this->meeting_at->locale('en')->isoFormat('dddd D MMMM YYYY [at] HH:mm') . ' (GMT), ' . ($this->meeting_mode === 'bureaux' ? 'at our offices' : 'by video call') : null;
    }

    public function structureLabel(): string
    {
        return self::STRUCTURES[$this->structure_type] ?? (string) $this->structure_type;
    }

    /** Numéro au format attendu par WhatsApp ; un numéro ivoirien saisi sans indicatif (07 …) reçoit le 225. */
    public function whatsappNumber(): string
    {
        $n = preg_replace(['/\D/', '/^00/'], '', (string) $this->phone);
        return preg_match('/^0\d{9}$/', $n) ? '225' . $n : $n;
    }
}
