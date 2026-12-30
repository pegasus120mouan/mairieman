<?php

namespace App\Support;

use App\Models\Service;
use App\Models\TicketSequence;
use Illuminate\Support\Facades\DB;

class TicketNumberGenerator
{
    public function next(Service $service): string
    {
        $date = now()->toDateString();

        return DB::transaction(function () use ($service, $date) {
            $sequence = TicketSequence::query()
                ->where('service_id', $service->id)
                ->whereDate('sequence_date', $date)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = TicketSequence::query()->create([
                    'service_id' => $service->id,
                    'sequence_date' => $date,
                    'last_number' => 0,
                ]);

                $sequence = TicketSequence::query()
                    ->whereKey($sequence->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $sequence->increment('last_number');
            $sequence->refresh();

            return $service->prefix.'-'.str_pad((string) $sequence->last_number, 3, '0', STR_PAD_LEFT);
        });
    }
}
