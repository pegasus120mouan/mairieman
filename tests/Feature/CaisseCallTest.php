<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaisseCallTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_can_open_the_caisse_desk(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        Counter::factory()->create(['user_id' => $agent->id]);

        $this->actingAs($agent)
            ->get(route('caisse.index'))
            ->assertRedirect();
    }

    public function test_agent_login_opens_assigned_counter_tickets(): void
    {
        $agent = User::factory()->create([
            'login' => 'awa.agent',
            'password' => 'password',
            'role' => User::ROLE_AGENT,
        ]);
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
            'number' => 'SG-010',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'awa.agent',
            'password' => 'password',
        ])->assertRedirect(route('caisse.index'));

        $this->actingAs($agent)
            ->get('/')
            ->assertRedirect(route('caisse.index'));

        $this->actingAs($agent)
            ->get(route('caisse.index'))
            ->assertRedirect(route('caisse.show', $counter));

        $this->actingAs($agent)
            ->get(route('caisse.show', $counter))
            ->assertOk()
            ->assertSee('Mes tickets')
            ->assertSee('SG-010')
            ->assertSee('Appeler le suivant');
    }

    public function test_agent_can_call_a_waiting_ticket_from_their_space(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'is_open' => true,
        ]);
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-011',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($agent)
            ->post(route('caisse.call-next', $counter))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('success', 'Ticket SG-011 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_by_user_id' => $agent->id,
        ]);
    }

    public function test_agent_cannot_open_another_counter(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        Counter::factory()->create(['user_id' => $agent->id]);
        $other = Counter::factory()->create(['user_id' => null]);

        $this->actingAs($agent)
            ->get(route('caisse.show', $other))
            ->assertForbidden();
    }

    public function test_unassigned_agent_sees_empty_space(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('caisse.index'))
            ->assertOk()
            ->assertSee('Aucun guichet ne vous est attribué.');
    }

    public function test_caisse_is_redirected_to_assigned_counter(): void
    {
        $caisse = User::factory()->caisse()->create();
        $counter = Counter::factory()->create(['user_id' => $caisse->id]);

        $this->actingAs($caisse)
            ->get(route('caisse.index'))
            ->assertRedirect(route('caisse.show', $counter));
    }

    public function test_call_next_takes_priority_ticket_first(): void
    {
        $caisse = User::factory()->caisse()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $caisse->id,
            'is_open' => true,
        ]);

        $normal = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-001',
            'priority' => false,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
        $priority = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-002',
            'priority' => true,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($caisse)
            ->post(route('caisse.call-next', $counter))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('success', 'Ticket SG-002 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $priority->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_by_user_id' => $caisse->id,
        ]);
        $this->assertDatabaseHas('tickets', [
            'id' => $normal->id,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);
    }

    public function test_cannot_call_next_while_a_ticket_is_in_progress(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'is_open' => true,
        ]);

        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-001',
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_at' => now(),
        ]);
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-002',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($admin)
            ->from(route('caisse.show', $counter))
            ->post(route('caisse.call-next', $counter))
            ->assertRedirect(route('caisse.show', $counter))
            ->assertSessionHas('error');
    }

    public function test_caisse_can_finish_then_call_the_next_ticket(): void
    {
        $caisse = User::factory()->caisse()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'user_id' => $caisse->id,
            'is_open' => true,
        ]);
        $current = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-001',
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
            'called_at' => now(),
        ]);
        $next = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-002',
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($caisse)
            ->post(route('caisse.finish', $counter))
            ->assertRedirect(route('caisse.show', $counter));

        $this->assertDatabaseHas('tickets', [
            'id' => $current->id,
            'status' => Ticket::STATUS_TRAITE,
        ]);

        $this->actingAs($caisse)
            ->post(route('caisse.call-next', $counter))
            ->assertSessionHas('success', 'Ticket SG-002 appelé.');

        $this->assertDatabaseHas('tickets', [
            'id' => $next->id,
            'status' => Ticket::STATUS_APPELE,
            'counter_id' => $counter->id,
        ]);
    }

    public function test_closed_counter_cannot_call_next(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->closed()->create([
            'service_id' => $service->id,
        ]);
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'status' => Ticket::STATUS_EN_ATTENTE,
        ]);

        $this->actingAs($admin)
            ->post(route('caisse.call-next', $counter))
            ->assertSessionHas('error', 'Ouvrez le guichet avant d\'appeler un ticket.');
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
