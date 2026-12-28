<?php

namespace App\Models;

use App\Support\I18n\Translator;
use Illuminate\Database\Eloquent\Model;

/** Texte de la version anglaise : traduction corrigée à la main ou automatique, ou texte en attente. */
class Translation extends Model
{
    protected $fillable = ['hash', 'source', 'target', 'status', 'path'];

    public const STATUSES = ['missing' => 'À traduire', 'review' => 'À vérifier', 'auto' => 'Automatique', 'manual' => 'Corrigée', 'file' => "D'origine"];

    protected static function booted(): void
    {
        $flush = fn () => app(Translator::class)->forget();
        static::saved($flush);
        static::deleted($flush);
    }

    /** Enregistre les textes sans traduction, pour les proposer dans le tableau de bord. */
    public static function note(array $sources, string $path): int
    {
        $rows = array_map(fn ($s) => ['hash' => sha1($s), 'source' => $s, 'status' => 'missing', 'path' => mb_substr($path, 0, 190), 'created_at' => now(), 'updated_at' => now()],
            array_filter($sources, fn ($s) => mb_strlen($s) <= 8000));
        return $rows ? static::query()->insertOrIgnore($rows) : 0;
    }
}
