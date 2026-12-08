<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'organization', 'structure_type', 'expertise', 'budget', 'deadline',
        'message', 'status', 'notes', 'source_url', 'ip', 'user_agent'];

    public const STATUSES = ['new' => 'Nouveau', 'read' => 'Lu', 'in_progress' => 'En cours', 'done' => 'Traité', 'spam' => 'Indésirable'];
    public const STRUCTURES = ['institution' => 'Institution publique', 'bailleur' => 'Bailleur / ONG', 'entreprise' => 'Entreprise', 'decideur' => 'Décideur / personnalité'];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function structureLabel(): string
    {
        return self::STRUCTURES[$this->structure_type] ?? (string) $this->structure_type;
    }
}
