<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Support\QueueException;
use App\Support\TicketIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        return $this->list($request, 'all', 'Liste des tickets');
    }

    public function enCours(Request $request): View
    {
        return $this->list($request, 'open', 'Tickets en cours');
    }

    public function traites(Request $request): View
    {
        return $this->list($request, 'closed', 'Tickets traités');
    }

    public function create(): View
    {
        return view('tickets.create', $this->formData());
    }

    public function store(Request $request, TicketIssuer $issuer): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->createRules());
        $service = Service::query()->findOrFail($validated['service_id']);
        $prestation = Prestation::query()->findOrFail($validated['prestation_id']);

        try {
            $issuer->issue(
                $service,
                $prestation,
                (bool) $validated['priority'],
                $validated['counter_id'] ?? null
            );
        } catch (QueueException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Ticket créé avec succès.');
    }

    public function print(Ticket $ticket): View
    {
        return view('tickets.print', [
            'ticket' => $ticket->load(['service', 'prestation', 'counter']),
        ]);
    }

    public function edit(Ticket $ticket): View
    {
        return view('tickets.edit', [
            'ticket' => $ticket->load(['service', 'prestation', 'counter']),
            ...$this->formData(),
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->normalizeOptionalFields($request);

        $validated = $request->validate($this->updateRules());

        $ticket->update($validated);

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Ticket mis à jour avec succès.');
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        $ticket->delete();

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Ticket supprimé avec succès.');
    }

    private function list(Request $request, string $scope, string $title): View
    {
        $query = Ticket::query()->with(['service', 'prestation', 'counter'])->latest('created_at')->latest('id');

        if ($scope === 'open') {
            $query->open();
        }

        if ($scope === 'closed') {
            $query->closed();
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('number', 'like', "%{$q}%")
                    ->orWhere('public_token', 'like', "%{$q}%")
                    ->orWhereHas('service', function ($serviceQuery) use ($q) {
                        $serviceQuery->where('name', 'like', "%{$q}%")
                            ->orWhere('code', 'like', "%{$q}%")
                            ->orWhere('prefix', 'like', "%{$q}%");
                    })
                    ->orWhereHas('prestation', function ($prestationQuery) use ($q) {
                        $prestationQuery->where('name', 'like', "%{$q}%")
                            ->orWhere('code', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('statut')) {
            $query->where('status', $request->string('statut')->toString());
        }

        if ($request->filled('service_id')) {
            $query->where('service_id', $request->integer('service_id'));
        }

        if ($request->boolean('tous')) {
            // Show tickets from every day.
        } elseif ($request->filled('jour')) {
            $query->whereDate('created_at', $request->string('jour')->toString());
        } else {
            $query->today();
        }

        return view('tickets.index', [
            'tickets' => $query->paginate(20)->withQueryString(),
            'services' => Service::query()->ordered()->get(),
            'prestations' => Prestation::query()->with('service')->ordered()->get(),
            'counters' => Counter::query()->ordered()->get(),
            'title' => $title,
            'scope' => $scope,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'services' => Service::query()->ordered()->get(),
            'prestations' => Prestation::query()->with('service')->ordered()->get(),
            'counters' => Counter::query()->with('service')->ordered()->get(),
        ];
    }

    private function normalizeOptionalFields(Request $request): void
    {
        if ($request->exists('counter_id') && trim((string) $request->input('counter_id')) === '') {
            $request->merge(['counter_id' => null]);
        }

        if ($request->exists('priority')) {
            $request->merge(['priority' => $request->boolean('priority')]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function createRules(): array
    {
        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')],
            'prestation_id' => [
                'required',
                'integer',
                Rule::exists('prestations', 'id')->where(function ($query) {
                    $query->where('service_id', request()->integer('service_id'));
                }),
            ],
            'counter_id' => ['nullable', 'integer', Rule::exists('counters', 'id')],
            'priority' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function updateRules(): array
    {
        return [
            'counter_id' => ['nullable', 'integer', Rule::exists('counters', 'id')],
            'status' => ['required', 'string', Rule::in(Ticket::STATUSES)],
            'priority' => ['required', 'boolean'],
        ];
    }
}
