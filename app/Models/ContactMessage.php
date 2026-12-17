<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'organization', 'structure_type', 'expertise', 'budget', 'deadline',
        'message', 'status', 'notes', 'source_url'];

    public const STATUSES = ['new' => 'Nouveau', 'read' => 'Lu', 'in_progress' => 'En cours', 'done' => 'Traité', 'spam' => 'Indésirable'];
    public const STRUCTURES = ['institution' => 'Institution publique', 'bailleur' => 'Bailleur / ONG', 'entreprise' => 'Entreprise', 'decideur' => 'Décideur / personnalité'];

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

    public function structureLabel(): string
    {
        return self::STRUCTURES[$this->structure_type] ?? (string) $this->structure_type;
    }
}
