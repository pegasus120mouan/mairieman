<?php

namespace App\Support;

use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketIssuer
{
    public function __construct(private TicketNumberGenerator $generator) {}

    public function issue(Service $service, Prestation $prestation, bool $priority = false, ?int $counterId = null): Ticket
    {
        if (! $service->is_active) {
            throw new QueueException('Ce service n\'accepte pas de tickets.');
        }

        if (! $prestation->is_active || (int) $prestation->service_id !== (int) $service->id) {
            throw new QueueException('Cette prestation n\'est pas disponible pour ce service.');
        }

        return DB::transaction(function () use ($service, $prestation, $priority, $counterId) {
            $ticket = Ticket::query()->create([
                'service_id' => $service->id,
                'prestation_id' => $prestation->id,
                'counter_id' => $counterId,
                'number' => $this->generator->next($service),
                'status' => Ticket::STATUS_EN_ATTENTE,
                'priority' => $priority,
                'public_token' => Str::lower(Str::random(40)),
            ]);

            TicketAuditor::record($ticket, 'created');

            return $ticket->fresh(['service', 'prestation', 'counter']);
        });
    }
}
