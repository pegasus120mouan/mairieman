<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicQueueApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_app_can_list_active_services_and_prestations(): void
    {
        [$service, $prestation] = $this->makeServiceWithPrestation();
        Service::factory()->inactive()->create(['name' => 'Service fermé']);
        Prestation::factory()->inactive()->create([
            'service_id' => $service->id,
            'name' => 'Prestation fermée',
        ]);

        $this->getJson('/api/services')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Secrétariat général')
            ->assertJsonPath('data.0.prestations.0.name', 'Dépôt de courrier')
            ->assertJsonMissing(['name' => 'Service fermé'])
            ->assertJsonMissing(['name' => 'Prestation fermée']);
    }

    public function test_mobile_app_can_create_and_track_a_ticket(): void
    {
        [$service, $prestation, $counter] = $this->makeServiceWithPrestation();

        $create = $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'priority' => false,
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.number', 'SG-001')
            ->assertJsonPath('data.status', Ticket::STATUS_EN_ATTENTE)
            ->assertJsonPath('data.position', 1)
            ->assertJsonPath('data.counter.id', $counter->id)
            ->assertJsonPath('data.counter.name', 'Guichet 1');

        $token = $create->json('data.public_token');

        $this->assertDatabaseHas('tickets', [
            'number' => 'SG-001',
            'public_token' => $token,
            'counter_id' => $counter->id,
        ]);
        $this->assertDatabaseHas('ticket_events', [
            'action' => 'created',
        ]);

        $this->getJson('/api/tickets/'.$token)
            ->assertOk()
            ->assertJsonPath('data.number', 'SG-001')
            ->assertJsonPath('data.service.name', 'Secrétariat général');
    }

    public function test_inactive_service_cannot_issue_a_ticket(): void
    {
        $service = Service::factory()->inactive()->create();
        $prestation = Prestation::factory()->create(['service_id' => $service->id]);

        $this->postJson('/api/tickets', [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
        ])->assertStatus(422);
    }

    /**
     * @return array{0: Service, 1: Prestation, 2: Counter}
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
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Guichet 1',
            'is_open' => true,
        ]);

        return [$service, $prestation, $counter];
    }
}
