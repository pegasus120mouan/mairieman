<?php

namespace Tests\Feature;

use App\Models\Direction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_direction_pages(): void
    {
        $this->get(route('directions.index'))->assertRedirect(route('login'));
        $this->post(route('directions.store'), [])->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_manage_directions(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('directions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_the_directions_list(): void
    {
        $admin = User::factory()->admin()->create();
        Direction::factory()->create([
            'name' => 'Direction des Ressources Humaines',
            'code' => 'DRH',
        ]);

        $this->actingAs($admin)
            ->get(route('directions.index'))
            ->assertOk()
            ->assertSee('Liste des directions')
            ->assertSee('Direction des Ressources Humaines')
            ->assertSee('DRH');
    }

    public function test_admin_can_create_a_direction(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('directions.store'), [
            'name' => 'Direction Financière',
            'code' => 'dfi',
            'description' => 'Gestion du budget communal',
            'is_active' => '1',
            'sort_order' => 2,
        ])->assertRedirect(route('directions.index'))
            ->assertSessionHas('success', 'Direction créée avec succès.');

        $this->assertDatabaseHas('directions', [
            'name' => 'Direction Financière',
            'code' => 'DFI',
            'description' => 'Gestion du budget communal',
            'is_active' => 1,
            'sort_order' => 2,
        ]);
    }

    public function test_direction_code_must_be_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Direction::factory()->create(['code' => 'DRH']);

        $this->actingAs($admin)
            ->from(route('directions.create'))
            ->post(route('directions.store'), [
                'name' => 'Autre direction',
                'code' => 'DRH',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('directions.create'))
            ->assertSessionHasErrors(['code']);
    }

    public function test_admin_can_update_and_delete_a_direction(): void
    {
        $admin = User::factory()->admin()->create();
        $direction = Direction::factory()->create([
            'name' => 'Ancien nom',
            'code' => 'OLD',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->put(route('directions.update', $direction), [
            'name' => 'Nouveau nom',
            'code' => 'NEW',
            'description' => 'Mise à jour',
            'is_active' => '0',
            'sort_order' => 5,
        ])->assertRedirect(route('directions.index'));

        $this->assertDatabaseHas('directions', [
            'id' => $direction->id,
            'name' => 'Nouveau nom',
            'code' => 'NEW',
            'is_active' => 0,
            'sort_order' => 5,
        ]);

        $this->actingAs($admin)
            ->delete(route('directions.destroy', $direction))
            ->assertRedirect(route('directions.index'));

        $this->assertDatabaseMissing('directions', ['id' => $direction->id]);
    }
}
