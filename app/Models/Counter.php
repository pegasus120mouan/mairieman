<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counter extends Model
{
    /** @use HasFactory<\Database\Factories\CounterFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_id',
        'user_id',
        'name',
        'code',
        'is_active',
        'is_open',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_open' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function prestations(): BelongsToMany
    {
        return $this->belongsToMany(Prestation::class);
    }

    /**
     * @return list<int>|null Null means every prestation of the service.
     */
    public function callablePrestationIds(): ?array
    {
        $ids = $this->relationLoaded('prestations')
            ? $this->prestations->pluck('id')->all()
            : $this->prestations()->pluck('prestations.id')->all();

        if ($ids === []) {
            return null;
        }

        return array_map('intval', $ids);
    }

    public function handlesPrestation(Ticket $ticket): bool
    {
        if ((int) $ticket->service_id !== (int) $this->service_id) {
            return false;
        }

        $ids = $this->callablePrestationIds();

        return $ids === null || in_array((int) $ticket->prestation_id, $ids, true);
    }

    public function handlesTicket(Ticket $ticket): bool
    {
        if (! $this->handlesPrestation($ticket)) {
            return false;
        }

        return $ticket->counter_id === null || (int) $ticket->counter_id === (int) $this->id;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Ticket>  $query
     * @return \Illuminate\Database\Eloquent\Builder<Ticket>
     */
    public function constrainTickets($query)
    {
        $query->where(function ($builder) {
            $builder->where('counter_id', $this->id)
                ->orWhere(function ($unassigned) {
                    $unassigned->whereNull('counter_id')
                        ->where('service_id', $this->service_id);

                    $ids = $this->callablePrestationIds();

                    if ($ids !== null) {
                        $unassigned->whereIn('prestation_id', $ids);
                    }
                });
        });

        return $query;
    }

    public function currentTicket(): ?Ticket
    {
        return $this->tickets()
            ->with(['service', 'prestation'])
            ->today()
            ->whereIn('status', [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS])
            ->latest('called_at')
            ->latest('id')
            ->first();
    }

    /**
     * @param  Builder<Counter>  $query
     * @return Builder<Counter>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @param  Builder<Counter>  $query
     * @return Builder<Counter>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
