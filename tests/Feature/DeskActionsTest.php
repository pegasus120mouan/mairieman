<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_can_call_a_specific_waiting_ticket(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'is_open' => true,
        ]);
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-001',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
        $target = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-002',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.call-ticket', [$counter, $target]))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('success', 'Ticket SG-002 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $target->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
        ]);
    }

    public function test_agent_can_requeue_cancel_and_transfer_a_ticket(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'name' => 'Guichet A',
            'is_open' => true,
        ]);
        $other = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Guichet B',
            'is_open' => true,
        ]);
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-030',
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_at' => now(),
            'called_by_user_id' => $agent->id,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.requeue', $counter))
            ->assertSessionHas('success', 'Ticket SG-030 remis en file.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
        $this->assertNotNull($ticket->fresh()->counter_id);

        $ticket->refresh()->update([
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_at' => now(),
            'called_by_user_id' => $agent->id,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.transfer', $counter), ['counter_id' => $other->id])
            ->assertSessionHas('success', 'Ticket SG-030 transféré vers Guichet B.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'counter_id' => $other->id,
        ]);

        $ticket->refresh()->update([
            'counter_id' => $counter->id,
            'status' => Ticket::STATUS_APPELE,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.cancel', $counter))
            ->assertSessionHas('success', 'Ticket SG-030 annulé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_ANNULE,
        ]);
    }

    public function test_desk_state_endpoint_returns_a_fingerprint(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $counter = Counter::factory()->create(['user_id' => $agent->id]);

        $this->actingAs($agent)
            ->getJson(route('caisse.state', $counter))
            ->assertOk()
            ->assertJsonStructure(['fingerprint']);
    }

    /**
     * @return array{0: Service, 1: Prestation}
     */
    private function makeServiceWithPrestation(): array
    {
        $service = Service::factory()->create([
            'name' => 'Secrétariat général',
            'code' => 'SG',
            'prefix' => 'SG',
        ]);
        $prestation = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Dépôt de courrier',
        ]);

        return [$service, $prestation];
    }
}
