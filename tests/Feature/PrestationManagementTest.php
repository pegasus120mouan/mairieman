<?php

namespace Tests\Feature;

use App\Models\Direction;
use App\Models\Prestation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_prestation_pages(): void
    {
        $this->get(route('prestations.index'))->assertRedirect(route('login'));
        $this->post(route('prestations.store'), [])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_manage_prestations(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('prestations.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_prestations_list(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create(['name' => 'Direction de l\'État Civil', 'code' => 'DEC']);
        $service = Service::factory()->create([
            'direction_id' => $direction->id,
            'name' => 'Guichet naissances',
            'code' => 'NAIS',
            'prefix' => 'NA',
        ]);
        Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Copie d\'acte de naissance',
            'code' => 'ACTE-NAIS',
            'estimated_duration' => 15,
        ]);

        $this->actingAs($admin)
            ->get(route('prestations.index'))
            ->assertOk()
            ->assertSee('Liste des prestations')
            ->assertSee('Copie d\'acte de naissance')
            ->assertSee('ACTE-NAIS')
            ->assertSee('Guichet naissances');
    }

    public function test_admin_can_create_a_prestation(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();

        $this->actingAs($admin)->post(route('prestations.store'), [
            'service_id' => $service->id,
            'name' => 'Légalisation de signature',
            'code' => 'leg-sig',
            'description' => 'Légalisation au guichet',
            'estimated_duration' => 10,
            'is_active' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('prestations.index'))
            ->assertSessionHas('success', 'Prestation créée avec succès.');

        $this->assertDatabaseHas('prestations', [
            'service_id' => $service->id,
            'name' => 'Légalisation de signature',
            'code' => 'LEG-SIG',
            'estimated_duration' => 10,
            'is_active' => 1,
            'sort_order' => 1,
        ]);
    }

    public function test_prestation_code_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();
        Prestation::factory()->create([
            'service_id' => $service->id,
            'code' => 'LEG-SIG',
        ]);

        $this->actingAs($admin)
            ->from(route('prestations.create'))
            ->post(route('prestations.store'), [
                'service_id' => $service->id,
                'name' => 'Autre prestation',
                'code' => 'LEG-SIG',
                'estimated_duration' => 12,
                'is_active' => '1',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('prestations.create'))
            ->assertSessionHasErrors(['code']);
    }

    public function test_admin_can_update_and_delete_a_prestation(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();
        $prestation = Prestation::factory()->create([
            'service_id' => $service->id,
            'name' => 'Ancienne prestation',
            'code' => 'OLD',
            'estimated_duration' => 20,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->put(route('prestations.update', $prestation), [
            'service_id' => $service->id,
            'name' => 'Nouvelle prestation',
            'code' => 'NEW',
            'description' => 'Mise à jour',
            'estimated_duration' => 25,
            'is_active' => '0',
            'sort_order' => 4,
        ])->assertRedirect(route('prestations.index'));

        $this->assertDatabaseHas('prestations', [
            'id' => $prestation->id,
            'name' => 'Nouvelle prestation',
            'code' => 'NEW',
            'estimated_duration' => 25,
            'is_active' => 0,
            'sort_order' => 4,
        ]);

        $this->actingAs($admin)
            ->delete(route('prestations.destroy', $prestation))
            ->assertRedirect(route('prestations.index'));

        $this->assertDatabaseMissing('prestations', ['id' => $prestation->id]);
    }

    public function test_service_with_prestations_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();
        Prestation::factory()->create(['service_id' => $service->id]);

        $this->actingAs($admin)
            ->delete(route('services.destroy', $service))
            ->assertRedirect(route('services.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }
}
