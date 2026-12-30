<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_is_assigned_to_the_least_loaded_counter_of_the_service(): void
    {
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $busy = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Caisse 1',
            'is_open' => true,
            'sort_order' => 1,
        ]);
        $free = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Caisse 2',
            'is_open' => true,
            'sort_order' => 2,
        ]);

        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $busy->id,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $create = $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.counter.id', $free->id)
            ->assertJsonPath('data.counter.name', 'Caisse 2');

        $this->assertDatabaseHas('tickets', [
            'number' => $create->json('data.number'),
            'service_id' => $service->id,
            'counter_id' => $free->id,
        ]);
    }

    public function test_counter_only_sees_tickets_assigned_to_it(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $mine = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'name' => 'Caisse 1',
            'is_open' => true,
        ]);
        $other = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Caisse 2',
            'is_open' => true,
        ]);

        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $other->id,
            'number' => 'SEC-001',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
        $assigned = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $mine->id,
            'number' => 'SEC-002',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->get(route('caisse.show', $mine))
            ->assertOk()
            ->assertSee('SEC-002')
            ->assertDontSee('SEC-001');

        $this->actingAs($agent)
            ->post(route('caisse.call-next', $mine))
            ->assertSessionHas('success', 'Ticket SEC-002 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $assigned->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $mine->id,
        ]);
    }

    public function test_counter_does_not_see_unassigned_tickets(): void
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
            'counter_id' => null,
            'number' => 'SEC-099',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->get(route('caisse.show', $counter))
            ->assertOk()
            ->assertDontSee('SEC-099');
    }

    public function test_ticket_creation_fails_when_the_service_has_no_counter(): void
    {
        $service = Service::factory()->create(['prefix' => 'SEC']);
        $prestation = Prestation::factory()->create(['service_id' => $service->id]);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Aucun guichet disponible pour cette prestation.');
    }

    /**
     * @return array{0: Service, 1: Prestation}
     */
    private function makeServiceWithPrestation(): array
    {
        $service = Service::factory()->create([
            'name' => 'Service État Civil',
            'code' => 'SEC',
            'prefix' => 'SEC',
        ]);
        $prestation = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Extrait de naissance',
        ]);

        return [$service, $prestation];
    }
}
