<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'radar_role',
        'radar_views',
    ];

    public const ROLES = ['admin' => 'Administrateur', 'editor' => 'Rédacteur'];

    /** Rôles dans le Radar BOMOKO ; un administrateur a tous les droits, sans rôle il n'y a pas d'accès. */
    public const RADAR_ROLES = ['direction' => 'Direction', 'commercial' => 'Responsable commercial', 'veille' => 'Chargé de veille', 'collaborateur' => 'Collaborateur'];

    /** Droits du radar : consulter, trier et qualifier, voir les montants internes, voir les pièces confidentielles, décider. */
    private const RADAR_RIGHTS = [
        'view' => ['direction', 'commercial', 'veille', 'collaborateur'],
        'sort' => ['direction', 'commercial', 'veille'],
        'money' => ['direction', 'commercial'],
        'documents' => ['direction', 'commercial'],
        'decide' => ['direction'],
    ];

    public const RADAR_ABILITIES = ['view', 'sort', 'money', 'documents', 'decide'];

    public function radar(string $right): bool
    {
        return $this->isAdmin() || in_array($this->radar_role, self::RADAR_RIGHTS[$right] ?? [], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'radar_views' => 'array',
        ];
    }
}
