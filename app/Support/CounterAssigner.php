<?php

namespace App\Support;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Collection;

class CounterAssigner
{
    public function assign(Service $service, Prestation $prestation, ?int $preferredCounterId = null, ?int $exceptTicketId = null): Counter
    {
        if ($preferredCounterId !== null) {
            return $this->preferred($service, $prestation, $preferredCounterId);
        }

        $counters = Counter::query()
            ->with('prestations')
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->ordered()
            ->lockForUpdate()
            ->get();

        $eligible = $counters
            ->filter(fn (Counter $counter) => $this->handles($counter, $service, $prestation))
            ->values();

        if ($eligible->isEmpty()) {
            throw new QueueException('Aucun guichet disponible pour cette prestation.');
        }

        $open = $eligible->filter(fn (Counter $counter) => $counter->is_open)->values();
        $pool = $open->isNotEmpty() ? $open : $eligible;

        return $this->leastLoaded($pool, $exceptTicketId);
    }

    private function preferred(Service $service, Prestation $prestation, int $counterId): Counter
    {
        $counter = Counter::query()
            ->with('prestations')
            ->lockForUpdate()
            ->find($counterId);

        if ($counter === null || (int) $counter->service_id !== (int) $service->id || ! $counter->is_active) {
            throw new QueueException('Ce guichet n\'appartient pas à ce service.');
        }

        if (! $this->handles($counter, $service, $prestation)) {
            throw new QueueException('Ce guichet ne traite pas cette prestation.');
        }

        return $counter;
    }

    private function handles(Counter $counter, Service $service, Prestation $prestation): bool
    {
        $ticket = new Ticket([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
        ]);

        return $counter->handlesPrestation($ticket);
    }

    /**
     * @param  Collection<int, Counter>  $counters
     */
    private function leastLoaded(Collection $counters, ?int $exceptTicketId = null): Counter
    {
        $loads = Ticket::query()
            ->selectRaw('counter_id, COUNT(*) as total')
            ->whereIn('counter_id', $counters->pluck('id'))
            ->today()
            ->whereIn('status', Ticket::OPEN_STATUSES)
            ->when($exceptTicketId, fn ($query) => $query->where('id', '!=', $exceptTicketId))
            ->groupBy('counter_id')
            ->pluck('total', 'counter_id');

        return $counters
            ->sortBy([
                fn (Counter $left, Counter $right) => ((int) ($loads[$left->id] ?? 0)) <=> ((int) ($loads[$right->id] ?? 0)),
                fn (Counter $left, Counter $right) => $left->sort_order <=> $right->sort_order,
                fn (Counter $left, Counter $right) => $left->id <=> $right->id,
            ])
            ->first();
    }
}
