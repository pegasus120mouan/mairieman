<?php

namespace App\Support;

use App\Models\Counter;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TicketCaller
{
    public function __construct(private CounterAssigner $assigner) {}

    public function callNext(Counter $counter, User $user): Ticket
    {
        return DB::transaction(function () use ($counter, $user) {
            $counter = Counter::query()->lockForUpdate()->findOrFail($counter->id);

            $this->assertCanCall($counter);

            if ($counter->currentTicket() !== null) {
                throw new QueueException('Terminez ou déclarez absent le ticket en cours avant d\'appeler le suivant.');
            }

            $ticket = $counter->constrainTickets(Ticket::query())
                ->where('status', Ticket::STATUS_EN_ATTENTE)
                ->today()
                ->orderByDesc('priority')
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new QueueException('Aucun ticket en attente pour les prestations de ce guichet.');
            }

            return $this->markCalled($ticket, $counter, $user, 'called');
        });
    }

    public function callTicket(Counter $counter, User $user, Ticket $ticket): Ticket
    {
        return DB::transaction(function () use ($counter, $user, $ticket) {
            $counter = Counter::query()->lockForUpdate()->findOrFail($counter->id);
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $this->assertCanCall($counter);

            if ($counter->currentTicket() !== null) {
                throw new QueueException('Terminez le ticket en cours avant d\'appeler un autre ticket.');
            }

            if (! $counter->handlesTicket($ticket)) {
                throw new QueueException($this->ticketMismatchMessage($ticket));
            }

            if ($ticket->status !== Ticket::STATUS_EN_ATTENTE) {
                throw new QueueException('Seul un ticket en attente peut être appelé.');
            }

            return $this->markCalled($ticket, $counter, $user, 'called_specific');
        });
    }

    public function recall(Counter $counter): Ticket
    {
        $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS]);

        $ticket->update([
            'called_at' => now(),
        ]);

        TicketAuditor::record($ticket, 'recalled');

        return $ticket->fresh(['service', 'prestation']);
    }

    public function start(Counter $counter): Ticket
    {
        $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE]);

        $ticket->update([
            'status' => Ticket::STATUS_EN_COURS,
            'started_at' => now(),
        ]);

        TicketAuditor::record($ticket, 'started');

        return $ticket->fresh(['service', 'prestation']);
    }

    public function finish(Counter $counter): Ticket
    {
        $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS]);

        $ticket->update([
            'status' => Ticket::STATUS_TRAITE,
            'started_at' => $ticket->started_at ?? now(),
            'finished_at' => now(),
        ]);

        TicketAuditor::record($ticket, 'finished');

        return $ticket->fresh(['service', 'prestation']);
    }

    public function markAbsent(Counter $counter): Ticket
    {
        $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE]);

        $ticket->update([
            'status' => Ticket::STATUS_ABSENT,
            'finished_at' => now(),
        ]);

        TicketAuditor::record($ticket, 'absent');

        return $ticket->fresh(['service', 'prestation']);
    }

    public function requeue(Counter $counter): Ticket
    {
        return DB::transaction(function () use ($counter) {
            $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS]);
            $ticket->loadMissing(['service', 'prestation']);
            $assigned = $this->assigner->assign($ticket->service, $ticket->prestation, null, $ticket->id);

            $ticket->update([
                'status' => Ticket::STATUS_EN_ATTENTE,
                'counter_id' => $assigned->id,
                'called_at' => null,
                'started_at' => null,
                'finished_at' => null,
                'called_by_user_id' => null,
            ]);

            TicketAuditor::record($ticket, 'requeued', ['counter_id' => $assigned->id]);

            return $ticket->fresh(['service', 'prestation', 'counter']);
        });
    }

    public function cancelCurrent(Counter $counter): Ticket
    {
        $ticket = $this->requireCurrentTicket($counter, [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS]);

        return $this->markCancelled($ticket);
    }

    public function cancelWaiting(Counter $counter, Ticket $ticket): Ticket
    {
        if (! $counter->handlesTicket($ticket)) {
            throw new QueueException($this->ticketMismatchMessage($ticket));
        }

        if ($ticket->status !== Ticket::STATUS_EN_ATTENTE) {
            throw new QueueException('Seul un ticket en attente peut être annulé depuis la file.');
        }

        return $this->markCancelled($ticket);
    }

    public function transfer(Counter $from, Counter $to, User $user): Ticket
    {
        return DB::transaction(function () use ($from, $to, $user) {
            $from = Counter::query()->lockForUpdate()->findOrFail($from->id);
            $to = Counter::query()->lockForUpdate()->findOrFail($to->id);

            if ((int) $from->id === (int) $to->id) {
                throw new QueueException('Choisissez un autre guichet pour le transfert.');
            }

            if ((int) $from->service_id !== (int) $to->service_id) {
                throw new QueueException('Le transfert n\'est possible que vers un guichet du même service.');
            }

            if (! $to->is_active || ! $to->is_open) {
                throw new QueueException('Le guichet de destination doit être ouvert.');
            }

            if ($to->currentTicket() !== null) {
                throw new QueueException('Le guichet de destination a déjà un ticket en cours.');
            }

            $ticket = $this->requireCurrentTicket($from, [Ticket::STATUS_APPELE, Ticket::STATUS_EN_COURS]);

            if (! $to->handlesPrestation($ticket)) {
                throw new QueueException('Le guichet de destination ne traite pas cette prestation.');
            }

            $ticket->update([
                'counter_id' => $to->id,
                'called_at' => now(),
                'called_by_user_id' => $user->id,
            ]);

            TicketAuditor::record($ticket, 'transferred', [
                'from_counter_id' => $from->id,
                'to_counter_id' => $to->id,
            ]);

            return $ticket->fresh(['service', 'prestation']);
        });
    }

    private function markCalled(Ticket $ticket, Counter $counter, User $user, string $action): Ticket
    {
        $ticket->update([
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_at' => now(),
            'called_by_user_id' => $user->id,
        ]);

        TicketAuditor::record($ticket, $action, ['counter_id' => $counter->id]);

        return $ticket->fresh(['service', 'prestation']);
    }

    private function markCancelled(Ticket $ticket): Ticket
    {
        $ticket->update([
            'status' => Ticket::STATUS_ANNULE,
            'finished_at' => now(),
        ]);

        TicketAuditor::record($ticket, 'cancelled');

        return $ticket->fresh(['service', 'prestation']);
    }

    private function ticketMismatchMessage(Ticket $ticket): string
    {
        if ($ticket->counter_id !== null) {
            return 'Ce ticket est attribué à un autre guichet.';
        }

        return 'Ce ticket n\'appartient pas aux prestations de ce guichet.';
    }

    private function assertCanCall(Counter $counter): void
    {
        if (! $counter->is_active) {
            throw new QueueException('Ce guichet est inactif.');
        }

        if (! $counter->is_open) {
            throw new QueueException('Ouvrez le guichet avant d\'appeler un ticket.');
        }
    }

    /**
     * @param  list<string>  $statuses
     */
    private function requireCurrentTicket(Counter $counter, array $statuses): Ticket
    {
        $ticket = $counter->currentTicket();

        if ($ticket === null || ! in_array($ticket->status, $statuses, true)) {
            throw new QueueException('Aucun ticket appelé sur ce guichet.');
        }

        return $ticket;
    }
}
