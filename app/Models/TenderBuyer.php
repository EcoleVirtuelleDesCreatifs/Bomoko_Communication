<?php

namespace App\Models;

use App\Support\Veille\Countries;
use Illuminate\Database\Eloquent\Model;

/** Ministère, collectivité ou organisme qui a publié au moins un avis. */
class TenderBuyer extends Model
{
    protected $fillable = ['key', 'name', 'country', 'kind', 'notices', 'last_notice_at'];
    protected $casts = ['last_notice_at' => 'datetime'];
    protected $attributes = ['notices' => 0];

    public function countryName(): string
    {
        return Countries::name($this->country);
    }
}
