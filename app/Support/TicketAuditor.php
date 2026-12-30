<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\TicketEvent;
use Illuminate\Support\Facades\Auth;

class TicketAuditor
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function record(Ticket $ticket, string $action, array $payload = []): void
    {
        TicketEvent::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'payload' => $payload === [] ? null : $payload,
        ]);
    }
}
