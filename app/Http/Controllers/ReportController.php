<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', $this->build($request));
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $this->build($request);
        $filename = 'rapport-tickets-'.$data['from'].'-'.$data['to'].'.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['Indicateur', 'Valeur'], ';');
            fputcsv($handle, ['Période', $data['from'].' au '.$data['to']], ';');
            fputcsv($handle, ['Tickets', $data['total']], ';');
            fputcsv($handle, ['Traités', $data['treated']], ';');
            fputcsv($handle, ['Absents', $data['absent']], ';');
            fputcsv($handle, ['Annulés', $data['cancelled']], ';');
            fputcsv($handle, ['Temps moyen d\'attente (min)', $data['avg_wait']], ';');
            fputcsv($handle, ['Temps moyen de traitement (min)', $data['avg_service']], ';');
            fputcsv($handle, [], ';');
            fputcsv($handle, ['Service', 'Tickets', 'Traités'], ';');

            foreach ($data['byService'] as $row) {
                fputcsv($handle, [$row['label'], $row['total'], $row['treated']], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function build(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->string('from')->toString())->startOfDay()
            : now()->startOfDay();
        $to = $request->filled('to')
            ? Carbon::parse($request->string('to')->toString())->endOfDay()
            : now()->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $tickets = Ticket::query()
            ->with(['service', 'prestation'])
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $called = $tickets->filter(fn (Ticket $ticket) => $ticket->called_at !== null);
        $served = $tickets->filter(fn (Ticket $ticket) => $ticket->started_at !== null && $ticket->finished_at !== null && $ticket->status === Ticket::STATUS_TRAITE);

        $avgWait = $called->avg(fn (Ticket $ticket) => $ticket->created_at->diffInMinutes($ticket->called_at));
        $avgService = $served->avg(fn (Ticket $ticket) => $ticket->started_at->diffInMinutes($ticket->finished_at));

        $byService = Service::query()
            ->ordered()
            ->get()
            ->map(function (Service $service) use ($tickets) {
                $group = $tickets->where('service_id', $service->id);

                return [
                    'label' => $service->name,
                    'total' => $group->count(),
                    'treated' => $group->where('status', Ticket::STATUS_TRAITE)->count(),
                ];
            })
            ->values();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total' => $tickets->count(),
            'treated' => $tickets->where('status', Ticket::STATUS_TRAITE)->count(),
            'absent' => $tickets->where('status', Ticket::STATUS_ABSENT)->count(),
            'cancelled' => $tickets->where('status', Ticket::STATUS_ANNULE)->count(),
            'waiting' => $tickets->where('status', Ticket::STATUS_EN_ATTENTE)->count(),
            'avg_wait' => $avgWait !== null ? round((float) $avgWait, 1) : 0,
            'avg_service' => $avgService !== null ? round((float) $avgService, 1) : 0,
            'byService' => $byService,
        ];
    }
}
