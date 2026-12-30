<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Condition de candidature, contrôlée avec sa preuve. */
class TenderCheck extends Model
{
    protected $fillable = ['tender_id', 'user_id', 'label', 'required', 'partner_ok', 'state', 'evidence', 'due_at'];
    protected $casts = ['required' => 'boolean', 'partner_ok' => 'boolean', 'due_at' => 'date'];

    public const STATES = ['unknown' => 'Inconnu', 'yes' => 'Satisfait', 'no' => 'Non satisfait', 'na' => 'Non applicable'];

    /** Conditions à vérifier par défaut dans le dossier officiel. */
    public const DEFAULTS = ['Ouvert aux entreprises (et non aux seuls individus)', 'Nationalité ou implantation demandée', 'Inscription préalable sur la plateforme de l\'acheteur', 'Références et années d\'expérience demandées',
        'Chiffre d\'affaires ou capacité financière', 'Équipe et experts demandés', 'Garantie de soumission', 'Pièces administratives, fiscales et sociales à jour'];
}
