<?php

namespace App\Support;

use App\Models\Ticket;

class TicketPresenter
{
    public function __construct(private QueueEstimator $estimator) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(Ticket $ticket): array
    {
        $ticket->loadMissing(['service', 'prestation', 'counter']);
        $wait = $this->estimator->forTicket($ticket);

        return [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'status' => $ticket->status,
            'status_label' => $ticket->status_label,
            'priority' => (bool) $ticket->priority,
            'public_token' => $ticket->public_token,
            'service' => $ticket->service ? [
                'id' => $ticket->service->id,
                'name' => $ticket->service->name,
                'code' => $ticket->service->code,
                'prefix' => $ticket->service->prefix,
            ] : null,
            'prestation' => $ticket->prestation ? [
                'id' => $ticket->prestation->id,
                'name' => $ticket->prestation->name,
                'code' => $ticket->prestation->code,
                'estimated_duration' => $ticket->prestation->estimated_duration,
            ] : null,
            'counter' => $ticket->counter ? [
                'id' => $ticket->counter->id,
                'name' => $ticket->counter->name,
                'code' => $ticket->counter->code,
            ] : null,
            'position' => $wait['position'],
            'waiting_ahead' => $wait['waiting_ahead'],
            'estimated_wait_minutes' => $wait['estimated_wait_minutes'],
            'called_at' => $ticket->called_at?->toIso8601String(),
            'started_at' => $ticket->started_at?->toIso8601String(),
            'finished_at' => $ticket->finished_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'tracking_url' => route('suivi.show', $ticket->public_token),
        ];
    }
}
