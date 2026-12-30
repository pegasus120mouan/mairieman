<?php

namespace Tests\Feature;

use App\Models\Direction;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_service_pages(): void
    {
        $this->get(route('services.index'))->assertRedirect(route('login'));
        $this->post(route('services.store'), [])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_manage_services(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('services.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_services_list(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create(['name' => 'Direction Financière', 'code' => 'DFI']);
        Service::factory()->create([
            'direction_id' => $direction->id,
            'name' => 'Service de la solde',
            'code' => 'SOLDE',
            'prefix' => 'SOL',
        ]);

        $this->actingAs($admin)
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee('Liste des services')
            ->assertSee('Service de la solde')
            ->assertSee('SOLDE')
            ->assertSee('Direction Financière');
    }

    public function test_admin_can_create_a_service(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create();

        $this->actingAs($admin)->post(route('services.store'), [
            'direction_id' => $direction->id,
            'name' => 'Guichet état civil',
            'code' => 'gec',
            'prefix' => 'ec',
            'description' => 'Délivrance des actes',
            'is_active' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('services.index'))
            ->assertSessionHas('success', 'Service créé avec succès.');

        $this->assertDatabaseHas('services', [
            'direction_id' => $direction->id,
            'name' => 'Guichet état civil',
            'code' => 'GEC',
            'prefix' => 'EC',
            'is_active' => 1,
            'sort_order' => 1,
        ]);
    }

    public function test_service_code_and_prefix_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create();
        Service::factory()->create([
            'direction_id' => $direction->id,
            'code' => 'GEC',
            'prefix' => 'EC',
        ]);

        $this->actingAs($admin)
            ->from(route('services.create'))
            ->post(route('services.store'), [
                'direction_id' => $direction->id,
                'name' => 'Autre service',
                'code' => 'GEC',
                'prefix' => 'EC',
                'is_active' => '1',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('services.create'))
            ->assertSessionHasErrors(['code', 'prefix']);
    }

    public function test_admin_can_update_and_delete_a_service(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create();
        $service = Service::factory()->create([
            'direction_id' => $direction->id,
            'name' => 'Ancien service',
            'code' => 'OLD',
            'prefix' => 'OL',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->put(route('services.update', $service), [
            'direction_id' => $direction->id,
            'name' => 'Nouveau service',
            'code' => 'NEW',
            'prefix' => 'NW',
            'description' => 'Mise à jour',
            'is_active' => '0',
            'sort_order' => 4,
        ])->assertRedirect(route('services.index'));

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Nouveau service',
            'code' => 'NEW',
            'prefix' => 'NW',
            'is_active' => 0,
            'sort_order' => 4,
        ]);

        $this->actingAs($admin)
            ->delete(route('services.destroy', $service))
            ->assertRedirect(route('services.index'));

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_direction_with_services_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create();
        Service::factory()->create(['direction_id' => $direction->id]);

        $this->actingAs($admin)
            ->delete(route('directions.destroy', $direction))
            ->assertRedirect(route('directions.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('directions', ['id' => $direction->id]);
    }
}
