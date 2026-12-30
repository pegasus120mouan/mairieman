<?php

use App\Models\Ticket;
use App\Support\CounterAssigner;
use App\Support\QueueException;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $assigner = app(CounterAssigner::class);

        Ticket::query()
            ->with(['service', 'prestation'])
            ->whereNull('counter_id')
            ->whereIn('status', Ticket::OPEN_STATUSES)
            ->orderBy('id')
            ->each(function (Ticket $ticket) use ($assigner) {
                if ($ticket->service === null || $ticket->prestation === null) {
                    return;
                }

                try {
                    $counter = $assigner->assign($ticket->service, $ticket->prestation);
                } catch (QueueException) {
                    return;
                }

                $ticket->update(['counter_id' => $counter->id]);
            });
    }

    public function down(): void
    {
        //
    }
};
