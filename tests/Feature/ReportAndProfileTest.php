<?php

namespace Tests\Feature;

use App\Models\Prestation;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_reports_and_export_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create(['name' => 'État Civil']);
        $prestation = Prestation::factory()->create(['service_id' => $service->id]);
        Ticket::factory()->create([
            'service_id' => $service->id,
            'prestation_id' => $prestation->id,
            'status' => Ticket::STATUS_TRAITE,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Rapports')
            ->assertSee('Temps moyen d\'attente', false)
            ->assertSee('État Civil');

        $this->actingAs($admin)
            ->get(route('reports.export'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->admin()->create([
            'name' => 'Kone',
            'email' => 'admin@mairie.test',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Mon profil');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Koné',
                'prenom' => 'Awa',
                'email' => 'awa@mairie.test',
                'contact' => '0700000000',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Koné',
            'email' => 'awa@mairie.test',
        ]);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'nouveau-secret',
                'password_confirmation' => 'nouveau-secret',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('nouveau-secret', $user->fresh()->password));
    }

    public function test_dashboard_shows_average_wait_and_service_times(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Temps moyen d\'attente', false)
            ->assertSee('Temps moyen de traitement', false);
    }
}
