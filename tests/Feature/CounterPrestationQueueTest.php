<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterPrestationQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_prestations_to_a_counter(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();
        $prestation = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Certification',
        ]);

        $this->actingAs($admin)->post(route('guichets.store'), [
            'service_id' => $service->id,
            'name' => 'Guichet 5',
            'is_active' => '1',
            'is_open' => '1',
            'sort_order' => 5,
            'prestation_ids' => [$prestation->id],
        ])->assertRedirect(route('guichets.index'));

        $counter = Counter::query()->where('name', 'Guichet 5')->first();

        $this->assertNotNull($counter);
        $this->assertTrue($counter->prestations()->whereKey($prestation->id)->exists());
    }

    public function test_counter_calls_only_its_assigned_prestation(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $service = Service::factory()->create(['prefix' => 'SEC']);
        $extraits = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Demande d\'extraits',
        ]);
        $certification = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Certification',
        ]);
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'is_open' => true,
        ]);
        $counter->prestations()->sync([$extraits->id]);

        $other = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $certification->id,
            'number' => 'SEC-001',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
        $mine = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $extraits->id,
            'counter_id' => $counter->id,
            'number' => 'SEC-002',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.call-next', $counter))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('success', 'Ticket SEC-002 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $mine->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
        ]);
        $this->assertDatabaseHas('tickets', [
            'id' => $other->id,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->get(route('caisse.show', $counter))
            ->assertOk()
            ->assertDontSee('SEC-001')
            ->assertSee('SEC-002');
    }

    public function test_counter_cannot_call_a_ticket_from_another_prestation(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $service = Service::factory()->create();
        $allowed = Prestation::factory()->create(['service_id' => $service->id]);
        $blocked = Prestation::factory()->create(['service_id' => $service->id]);
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'is_open' => true,
        ]);
        $counter->prestations()->sync([$allowed->id]);
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $blocked->id,
            'number' => 'SEC-010',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.call-ticket', [$counter, $ticket]))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('error', 'Ce ticket n\'est pas attribué à ce guichet.');
    }
}
