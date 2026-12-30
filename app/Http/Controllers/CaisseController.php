<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\Ticket;
use App\Support\QueueEstimator;
use App\Support\QueueException;
use App\Support\TicketCaller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CaisseController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $assigned = Counter::query()
            ->active()
            ->where('user_id', $user->id)
            ->ordered()
            ->first();

        if ($assigned !== null && ! $user->isAdmin()) {
            return redirect()->route('caisse.show', $assigned);
        }

        if ($user->isAgent()) {
            return view('caisse.index', [
                'counters' => collect(),
                'unassignedAgent' => true,
            ]);
        }

        $counters = Counter::query()
            ->with(['service', 'user'])
            ->active()
            ->when(! $user->isAdmin() && $assigned === null, function ($query) use ($user) {
                $query->where(function ($builder) use ($user) {
                    $builder->whereNull('user_id')->orWhere('user_id', $user->id);
                });
            })
            ->ordered()
            ->get();

        return view('caisse.index', [
            'counters' => $counters,
            'unassignedAgent' => false,
        ]);
    }

    public function show(Request $request, Counter $counter, QueueEstimator $estimator): View
    {
        $this->authorizeCounter($request, $counter);

        $counter->load(['service', 'user', 'prestations']);

        $waitingTickets = $counter->constrainTickets(Ticket::query())
            ->with('prestation')
            ->where('status', Ticket::STATUS_EN_ATTENTE)
            ->today()
            ->orderByDesc('priority')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $todayTickets = Ticket::query()
            ->with('prestation')
            ->where('service_id', $counter->service_id)
            ->today()
            ->where(function ($query) use ($counter) {
                $counter->constrainTickets($query);
                $query->orWhere('counter_id', $counter->id);
            })
            ->orderByDesc('priority')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $nextTicket = $waitingTickets->first();

        return view('caisse.show', [
            'counter' => $counter,
            'currentTicket' => $counter->currentTicket(),
            'waitingTickets' => $waitingTickets,
            'todayTickets' => $todayTickets,
            'nextWait' => $nextTicket ? $estimator->forTicket($nextTicket) : null,
            'transferCounters' => Counter::query()
                ->active()
                ->where('is_open', true)
                ->where('service_id', $counter->service_id)
                ->where('id', '!=', $counter->id)
                ->ordered()
                ->get(),
        ]);
    }

    public function state(Request $request, Counter $counter): JsonResponse
    {
        $this->authorizeCounter($request, $counter);

        $current = $counter->currentTicket();
        $waitingCount = $counter->constrainTickets(Ticket::query())
            ->where('status', Ticket::STATUS_EN_ATTENTE)
            ->today()
            ->count();
        $latestId = $counter->constrainTickets(Ticket::query())
            ->today()
            ->max('id');

        return response()->json([
            'fingerprint' => implode(':', [
                $counter->is_open ? '1' : '0',
                $current?->id ?? '0',
                $current?->status ?? '',
                $current?->called_at?->timestamp ?? '0',
                $waitingCount,
                $latestId ?? '0',
            ]),
        ]);
    }

    public function open(Request $request, Counter $counter): RedirectResponse
    {
        $this->authorizeCounter($request, $counter);

        $userId = $counter->user_id;

        if ($userId === null && ! $request->user()->isAdmin()) {
            $alreadyAssigned = Counter::query()
                ->where('user_id', $request->user()->id)
                ->exists();

            if (! $alreadyAssigned) {
                $userId = $request->user()->id;
            }
        }

        $counter->update([
            'is_open' => true,
            'user_id' => $userId,
        ]);

        return redirect()
            ->route('caisse.show', $counter)
            ->with('success', 'Guichet ouvert.');
    }

    public function close(Request $request, Counter $counter): RedirectResponse
    {
        $this->authorizeCounter($request, $counter);

        if ($counter->currentTicket() !== null) {
            return redirect()
                ->route('caisse.show', $counter)
                ->with('error', 'Terminez le ticket en cours avant de fermer le guichet.');
        }

        $counter->update(['is_open' => false]);

        return redirect()
            ->route('caisse.show', $counter)
            ->with('success', 'Guichet fermé.');
    }

    public function callNext(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $request, $caller) {
            $ticket = $caller->callNext($counter, $request->user());

            return 'Ticket '.$ticket->number.' appelé.';
        });
    }

    public function recall(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->recall($counter);

            return 'Ticket '.$ticket->number.' rappelé.';
        });
    }

    public function start(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->start($counter);

            return 'Traitement du ticket '.$ticket->number.' démarré.';
        });
    }

    public function finish(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->finish($counter);

            return 'Ticket '.$ticket->number.' traité.';
        });
    }

    public function absent(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->markAbsent($counter);

            return 'Ticket '.$ticket->number.' déclaré absent.';
        });
    }

    public function requeue(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->requeue($counter);

            return 'Ticket '.$ticket->number.' remis en file.';
        });
    }

    public function cancelCurrent(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $caller) {
            $ticket = $caller->cancelCurrent($counter);

            return 'Ticket '.$ticket->number.' annulé.';
        });
    }

    public function transfer(Request $request, Counter $counter, TicketCaller $caller): RedirectResponse
    {
        $validated = $request->validate([
            'counter_id' => ['required', 'integer', 'exists:counters,id'],
        ]);

        $target = Counter::query()->findOrFail($validated['counter_id']);

        return $this->runAction($request, $counter, function () use ($counter, $target, $request, $caller) {
            $ticket = $caller->transfer($counter, $target, $request->user());

            return 'Ticket '.$ticket->number.' transféré vers '.$target->name.'.';
        });
    }

    public function callTicket(Request $request, Counter $counter, Ticket $ticket, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $ticket, $request, $caller) {
            $called = $caller->callTicket($counter, $request->user(), $ticket);

            return 'Ticket '.$called->number.' appelé.';
        });
    }

    public function cancelWaiting(Request $request, Counter $counter, Ticket $ticket, TicketCaller $caller): RedirectResponse
    {
        return $this->runAction($request, $counter, function () use ($counter, $ticket, $caller) {
            $cancelled = $caller->cancelWaiting($counter, $ticket);

            return 'Ticket '.$cancelled->number.' annulé.';
        });
    }

    private function runAction(Request $request, Counter $counter, callable $action): RedirectResponse
    {
        $this->authorizeCounter($request, $counter);

        try {
            $message = $action();
        } catch (QueueException $exception) {
            return redirect()
                ->route('caisse.show', $counter)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('caisse.show', $counter)
            ->with('success', $message);
    }

    private function authorizeCounter(Request $request, Counter $counter): void
    {
        $user = $request->user();

        abort_unless($counter->is_active, 404);

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isAgent()) {
            abort_unless((int) $counter->user_id === (int) $user->id, 403);

            return;
        }

        $assigned = Counter::query()
            ->active()
            ->where('user_id', $user->id)
            ->exists();

        if ($assigned) {
            abort_unless((int) $counter->user_id === (int) $user->id, 403);

            return;
        }

        abort_unless($counter->user_id === null || (int) $counter->user_id === (int) $user->id, 403);
    }
}
