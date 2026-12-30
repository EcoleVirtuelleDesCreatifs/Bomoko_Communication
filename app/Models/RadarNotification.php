<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Journal d'envoi : une clé par événement, objet, version et destinataire. */
class RadarNotification extends Model
{
    protected $fillable = ['key', 'event', 'tender_id', 'recipient', 'status', 'attempts', 'error', 'sent_at'];
    protected $casts = ['sent_at' => 'datetime'];
}
