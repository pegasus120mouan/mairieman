<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory;

    public const STATUS_EN_ATTENTE = 'en_attente';

    public const STATUS_APPELE = 'appele';

    public const STATUS_EN_COURS = 'en_cours';

    public const STATUS_TRAITE = 'traite';

    public const STATUS_ABSENT = 'absent';

    public const STATUS_ANNULE = 'annule';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_EN_ATTENTE,
        self::STATUS_APPELE,
        self::STATUS_EN_COURS,
        self::STATUS_TRAITE,
        self::STATUS_ABSENT,
        self::STATUS_ANNULE,
    ];

    /**
     * @var list<string>
     */
    public const OPEN_STATUSES = [
        self::STATUS_EN_ATTENTE,
        self::STATUS_APPELE,
        self::STATUS_EN_COURS,
    ];

    /**
     * @var list<string>
     */
    public const CLOSED_STATUSES = [
        self::STATUS_TRAITE,
        self::STATUS_ABSENT,
        self::STATUS_ANNULE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_id',
        'prestation_id',
        'counter_id',
        'number',
        'status',
        'priority',
        'public_token',
        'called_at',
        'started_at',
        'finished_at',
        'called_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'boolean',
            'counter_id' => 'integer',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function prestation(): BelongsTo
    {
        return $this->belongsTo(Prestation::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    public function calledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'called_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_EN_ATTENTE => 'En attente',
            self::STATUS_APPELE => 'Appelé',
            self::STATUS_EN_COURS => 'En cours',
            self::STATUS_TRAITE => 'Traité',
            self::STATUS_ABSENT => 'Absent',
            self::STATUS_ANNULE => 'Annulé',
            default => (string) $this->status,
        };
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', now()->toDateString());
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    /**
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereIn('status', self::CLOSED_STATUSES);
    }
}
