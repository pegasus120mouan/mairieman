<?php

namespace App\Support;

use App\Models\Ticket;

class QueueEstimator
{
    /**
     * @return array{position: int, waiting_ahead: int, estimated_wait_minutes: int}
     */
    public function forTicket(Ticket $ticket): array
    {
        if ($ticket->status !== Ticket::STATUS_EN_ATTENTE) {
            return [
                'position' => 0,
                'waiting_ahead' => 0,
                'estimated_wait_minutes' => 0,
            ];
        }

        $ahead = Ticket::query()
            ->with('prestation')
            ->where('status', Ticket::STATUS_EN_ATTENTE)
            ->today()
            ->where(function ($query) use ($ticket) {
                if ($ticket->counter_id) {
                    $query->where('counter_id', $ticket->counter_id)
                        ->orWhere(function ($unassigned) use ($ticket) {
                            $unassigned->whereNull('counter_id')
                                ->where('service_id', $ticket->service_id)
                                ->where('prestation_id', $ticket->prestation_id);
                        });

                    return;
                }

                $query->where('service_id', $ticket->service_id)
                    ->where('prestation_id', $ticket->prestation_id);
            })
            ->where(function ($query) use ($ticket) {
                $query->where('priority', '>', $ticket->priority)
                    ->orWhere(function ($samePriority) use ($ticket) {
                        $samePriority->where('priority', $ticket->priority)
                            ->where(function ($older) use ($ticket) {
                                $older->where('created_at', '<', $ticket->created_at)
                                    ->orWhere(function ($sameTime) use ($ticket) {
                                        $sameTime->where('created_at', $ticket->created_at)
                                            ->where('id', '<', $ticket->id);
                                    });
                            });
                    });
            })
            ->get();

        $minutes = $ahead->sum(fn (Ticket $waiting) => max(5, (int) ($waiting->prestation?->estimated_duration ?? 10)));

        return [
            'position' => $ahead->count() + 1,
            'waiting_ahead' => $ahead->count(),
            'estimated_wait_minutes' => (int) $minutes,
        ];
    }
}
