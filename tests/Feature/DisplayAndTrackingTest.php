<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_screen_is_public_and_shows_called_tickets(): void
    {
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $counter = Counter::factory()->create([
            'service_id' => $service->id,
            'name' => 'Guichet 1',
            'is_open' => true,
        ]);
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'counter_id' => $counter->id,
            'number' => 'SG-020',
            'status' => Ticket::STATUS_APPELE,
            'called_at' => now(),
        ]);

        $this->get(route('display.index'))
            ->assertOk()
            ->assertSee('Écran d\'appel', false)
            ->assertSee('Plein écran')
            ->assertSee('SG-020')
            ->assertSee('Guichet 1');

        $this->getJson(route('display.state'))
            ->assertOk()
            ->assertJsonPath('latest.number', 'SG-020');
    }

    public function test_citizen_can_track_a_ticket_with_its_token(): void
    {
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-021',
            'public_token' => 'suivi-token-demo',
        ]);

        $this->get(route('suivi.form'))->assertOk()->assertSee('Suivre mon ticket');

        $this->post(route('suivi.lookup'), ['token' => 'suivi-token-demo'])
            ->assertRedirect(route('suivi.show', 'suivi-token-demo'));

        $this->get(route('suivi.show', $ticket->public_token))
            ->assertOk()
            ->assertSee('SG-021')
            ->assertSee('En attente');
    }

    public function test_admin_can_print_a_ticket(): void
    {
        $admin = User::factory()->admin()->create();
        [$service, $prestation] = $this->makeServiceWithPrestation();
        $ticket = Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'number' => 'SG-022',
        ]);

        $this->actingAs($admin)
            ->get(route('tickets.print', $ticket))
            ->assertOk()
            ->assertSee('SG-022')
            ->assertSee($ticket->public_token);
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
