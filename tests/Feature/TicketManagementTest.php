<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_ticket_pages(): void
    {
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->post(route('tickets.store'), [])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_manage_tickets(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('tickets.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_tickets_list(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation('SG', 'SG');
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-001',
        ]);

        $this->actingAs($admin)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Liste des tickets')
            ->assertSee('SG-001')
            ->assertSee('Secrétariat général')
            ->assertSee('Prestation demandée');
    }

    public function test_admin_can_create_tickets_with_daily_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation('SG', 'SG');

        $this->actingAs($admin)->post(route('tickets.store'), [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'priority' => '0',
        ])->assertRedirect(route('tickets.index'))
            ->assertSessionHas('success', 'Ticket créé avec succès.');

        $this->actingAs($admin)->post(route('tickets.store'), [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'priority' => '1',
        ])->assertRedirect(route('tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'service_id' => $service->id,
            'number' => 'SG-001',
            'status' => Ticket::STATUS_EN_ATTENTE,
            'priority' => 0,
        ]);
        $this->assertDatabaseHas('tickets', [
            'service_id' => $service->id,
            'number' => 'SG-002',
            'priority' => 1,
        ]);
    }

    public function test_ticket_numbers_restart_each_day(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation('RH', 'PERS');

        Carbon::setTestNow('2026-12-29 10:00:00');

        $this->actingAs($admin)->post(route('tickets.store'), [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'priority' => '0',
        ])->assertRedirect(route('tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'service_id' => $service->id,
            'number' => 'RH-001',
        ]);

        Carbon::setTestNow('2026-12-30 08:00:00');

        $this->actingAs($admin)->post(route('tickets.store'), [
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'priority' => '0',
        ])->assertRedirect(route('tickets.index'));

        $this->assertSame(2, Ticket::query()->where('service_id', $service->id)->where('number', 'RH-001')->count());

        Carbon::setTestNow();
    }

    public function test_prestation_must_belong_to_the_selected_service(): void
    {
        $admin = User::factory()->admin()->create();
        [$service] = $this->makeServiceWithPrestation('SG', 'SG');
        [, $otherPrestation] = $this->makeServiceWithPrestation('RH', 'PERS');

        $this->actingAs($admin)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'service_id' => $service->id,
                'prestation_id' => $otherPrestation->id,
                'priority' => '0',
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors(['prestation_id']);
    }

    public function test_admin_can_update_and_delete_a_ticket(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation('SG', 'SG');
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-010',
            'status' => Ticket::STATUS_EN_ATTENTE,
            'priority' => false,
        ]);

        $counter = \App\Models\Counter::factory()->create([
            'service_id' => $service->id,
        ]);

        $this->actingAs($admin)->put(route('tickets.update', $ticket), [
            'status' => Ticket::STATUS_TRAITE,
            'priority' => '1',
            'counter_id' => $counter->id,
        ])->assertRedirect(route('tickets.index'));

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_TRAITE,
            'priority' => 1,
            'counter_id' => $counter->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('tickets.destroy', $ticket))
            ->assertRedirect(route('tickets.index'));

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_prestation_with_tickets_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation('SG', 'SG');
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('prestations.destroy', $prestation))
            ->assertRedirect(route('prestations.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('prestations', ['id' => $prestation->id]);
    }

    /**
     * @return array{0: Service, 1: Prestation}
     */
    private function makeServiceWithPrestation(string $prefix, string $code): array
    {
        $service = Service::factory()->create([
            'name' => $code === 'SG' ? 'Secrétariat général' : 'Service du personnel',
            'code' => $code,
            'prefix' => $prefix,
        ]);
        $prestation = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => $code === 'SG' ? 'Dépôt de courrier' : 'Attestation de travail',
        ]);
        Counter::factory()->create([
            'service_id' => $service->id,
            'is_open' => true,
        ]);

        return [$service, $prestation];
    }
}
