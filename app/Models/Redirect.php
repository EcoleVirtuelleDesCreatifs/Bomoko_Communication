<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_url', 'status_code', 'hits', 'last_hit_at', 'is_active'];
    protected $casts = ['is_active' => 'boolean', 'last_hit_at' => 'datetime'];

    public static function normalize(string $path): string
    {
        $p = parse_url(trim($path), PHP_URL_PATH) ?: '/';
        $p = '/' . ltrim(rawurldecode($p), '/');
        return $p === '/' ? '/' : rtrim($p, '/');
    }
}
