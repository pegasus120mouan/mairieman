<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_counter_pages(): void
    {
        $this->get(route('guichets.index'))->assertRedirect(route('login'));
    }

    public function test_caisse_cannot_manage_counters(): void
    {
        $caisse = User::factory()->caisse()->create();

        $this->actingAs($caisse)
            ->get(route('guichets.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_and_update_a_counter(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $service = Service::factory()->create(['name' => 'Secrétariat général']);

        $this->actingAs($admin)->post(route('guichets.store'), [
            'service_id' => $service->id,
            'user_id' => $agent->id,
            'name' => 'Guichet secrétariat 1',
            'is_active' => '1',
            'is_open' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('guichets.index'))
            ->assertSessionHas('success', 'Guichet créé avec succès.');

        $counter = Counter::query()->where('name', 'Guichet secrétariat 1')->first();

        $this->assertNotNull($counter);
        $this->assertSame('CAISSE 01', $counter->code);
        $this->assertSame($agent->id, $counter->user_id);

        $this->actingAs($admin)->put(route('guichets.update', $counter), [
            'service_id' => $service->id,
            'user_id' => '',
            'name' => 'Guichet accueil',
            'is_active' => '1',
            'is_open' => '0',
            'sort_order' => 2,
        ])->assertRedirect(route('guichets.index'));

        $this->assertDatabaseHas('counters', [
            'id' => $counter->id,
            'name' => 'Guichet accueil',
            'code' => 'CAISSE 01',
            'user_id' => null,
            'is_open' => 0,
        ]);
    }

    public function test_counter_code_is_generated_automatically(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();
        Counter::factory()->create([
            'service_id' => $service->id,
            'code' => 'CAISSE 01',
        ]);

        $this->actingAs($admin)->post(route('guichets.store'), [
            'service_id' => $service->id,
            'name' => 'Caisse 2',
            'is_active' => '1',
            'is_open' => '0',
            'sort_order' => 2,
        ])->assertRedirect(route('guichets.index'));

        $this->assertDatabaseHas('counters', [
            'name' => 'Caisse 2',
            'code' => 'CAISSE 02',
        ]);
    }

    public function test_counter_with_tickets_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $counter = Counter::factory()->create();
        \App\Models\Ticket::factory()->create([
            'service_id' => $counter->service_id,
            'counter_id' => $counter->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('guichets.destroy', $counter))
            ->assertRedirect(route('guichets.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('counters', ['id' => $counter->id]);
    }

    public function test_admin_cannot_be_assigned_to_a_counter(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();

        $this->actingAs($admin)
            ->from(route('guichets.create'))
            ->post(route('guichets.store'), [
                'service_id' => $service->id,
                'user_id' => $admin->id,
                'name' => 'Guichet test',
                'is_active' => '1',
                'is_open' => '0',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('guichets.create'))
            ->assertSessionHasErrors(['user_id']);
    }

    public function test_agent_cannot_be_assigned_to_two_counters(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $first = Counter::factory()->create(['user_id' => $agent->id]);
        $second = Counter::factory()->create(['user_id' => null]);

        $this->actingAs($admin)
            ->from(route('guichets.index'))
            ->put(route('guichets.assign', $second), [
                'user_id' => $agent->id,
            ])
            ->assertRedirect(route('guichets.index'))
            ->assertSessionHasErrors(['user_id']);

        $this->assertDatabaseHas('counters', [
            'id' => $first->id,
            'user_id' => $agent->id,
        ]);
        $this->assertDatabaseHas('counters', [
            'id' => $second->id,
            'user_id' => null,
        ]);
    }

    public function test_admin_can_assign_a_free_counter_to_an_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);
        $counter = Counter::factory()->create(['user_id' => null]);

        $this->actingAs($admin)
            ->put(route('utilisateurs.assign-counter', $agent), [
                'counter_id' => $counter->id,
            ])
            ->assertRedirect(route('utilisateurs.agents'))
            ->assertSessionHas('success', 'Guichet attribué avec succès.');

        $this->assertDatabaseHas('counters', [
            'id' => $counter->id,
            'user_id' => $agent->id,
        ]);
    }
}
