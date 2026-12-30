<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DisplayController extends Controller
{
    public function index(): View
    {
        return view('display.index', $this->payload());
    }

    public function state(): JsonResponse
    {
        return response()->json($this->payload());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $called = Ticket::query()
            ->with(['service', 'prestation', 'counter'])
            ->today()
            ->whereIn('status', [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS])
            ->whereNotNull('counter_id')
            ->orderByDesc('called_at')
            ->orderByDesc('id')
            ->get();

        $waitingByCounter = Counter::query()
            ->active()
            ->with('prestations')
            ->ordered()
            ->get()
            ->map(function (Counter $counter) {
                $next = $counter->constrainTickets(Ticket::query())
                    ->where('status', Ticket::STATUS_EN_ATTENTE)
                    ->today()
                    ->orderByDesc('priority')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->limit(3)
                    ->pluck('number')
                    ->values()
                    ->all();

                return [
                    'id' => $counter->id,
                    'name' => $counter->name,
                    'waiting' => $counter->constrainTickets(Ticket::query())
                        ->where('status', Ticket::STATUS_EN_ATTENTE)
                        ->today()
                        ->count(),
                    'next' => $next,
                ];
            });

        return [
            'now' => now()->format('H:i'),
            'called' => $called->map(fn (Ticket $ticket) => [
                'number' => $ticket->number,
                'status' => $ticket->status,
                'status_label' => $ticket->status_label,
                'service' => $ticket->service?->name,
                'prestation' => $ticket->prestation?->name,
                'counter' => $ticket->counter?->name,
                'counter_code' => $ticket->counter?->code,
                'called_at' => $ticket->called_at?->format('H:i'),
                'priority' => (bool) $ticket->priority,
            ])->values(),
            'latest' => $called->first() ? [
                'number' => $called->first()->number,
                'counter' => $called->first()->counter?->name,
                'service' => $called->first()->service?->name,
            ] : null,
            'waiting' => $waitingByCounter,
            'open_counters' => Counter::query()->active()->where('is_open', true)->count(),
        ];
    }
}
