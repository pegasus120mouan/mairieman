<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CAISSE = 'caisse';

    public const ROLE_AGENT = 'agent';

    /**
     * @var list<string>
     */
    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_CAISSE,
        self::ROLE_AGENT,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'prenom',
        'login',
        'email',
        'contact',
        'matricule',
        'role',
        'avatar',
        'password',
        'code_pin',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'code_pin',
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
            'code_pin' => 'hashed',
        ];
    }

    public function getAvatarUrlAttribute(): string
    {
        $avatar = is_string($this->avatar) ? trim($this->avatar) : '';

        if ($avatar === '') {
            return asset('assets/img/avatars/1.png');
        }

        if (str_contains($avatar, '/')) {
            return Storage::disk('public')->url($avatar);
        }

        return asset('assets/img/avatars/'.$avatar);
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Administrateur',
            self::ROLE_CAISSE => 'Caisse',
            self::ROLE_AGENT => 'Agent',
            default => (string) $this->role,
        };
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->name.' '.($this->prenom ?? ''));
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isCaisse(): bool
    {
        return $this->role === self::ROLE_CAISSE;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    public function canCallTickets(): bool
    {
        return $this->isAdmin() || $this->isCaisse() || $this->isAgent();
    }

    public function homeRouteName(): string
    {
        return $this->isAdmin() ? 'dashboard' : 'caisse.index';
    }

    public function canBeAssignedToCounter(): bool
    {
        return $this->isAgent() || $this->isCaisse();
    }

    public function counter(): HasOne
    {
        return $this->hasOne(Counter::class);
    }

    /**
     * @return list<string>
     */
    public static function counterAssignableRoles(): array
    {
        return [self::ROLE_AGENT, self::ROLE_CAISSE];
    }
}
