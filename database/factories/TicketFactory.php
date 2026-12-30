<?php

namespace Database\Factories;

use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'prestation_id' => Prestation::factory(),
            'counter_id' => null,
            'number' => strtoupper(fake()->unique()->bothify('T-###')),
            'status' => Ticket::STATUS_EN_ATTENTE,
            'priority' => false,
            'public_token' => Str::lower(Str::random(40)),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Ticket $ticket) {
            if ($ticket->prestation_id && ! $ticket->service_id) {
                $ticket->service_id = Prestation::query()->find($ticket->prestation_id)?->service_id;
            }
        })->afterCreating(function (Ticket $ticket) {
            $prestation = $ticket->prestation;

            if ($prestation && (int) $prestation->service_id !== (int) $ticket->service_id) {
                $ticket->forceFill(['service_id' => $prestation->service_id])->save();
            }
        });
    }
}
