<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UtilisateurCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_user_pages(): void
    {
        $this->get(route('utilisateurs.index'))->assertRedirect(route('login'));
        $this->get(route('utilisateurs.create'))->assertRedirect(route('login'));
        $this->post(route('utilisateurs.store'), [])->assertRedirect(route('login'));
    }

    public function test_admin_can_open_the_create_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('utilisateurs.create'))
            ->assertOk()
            ->assertSee('Créer un utilisateur')
            ->assertSee('Login');
    }

    public function test_admin_can_create_a_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('utilisateurs.store'), [
            'name' => 'Kouassi',
            'prenom' => 'Awa',
            'login' => 'awa.kouassi',
            'email' => 'awa@mairie-man.test',
            'contact' => '0700112233',
            'matricule' => 'AGT-1001',
            'role' => User::ROLE_AGENT,
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
        ]);

        $response->assertRedirect(route('utilisateurs.index'));
        $response->assertSessionHas('success', 'Utilisateur créé avec succès.');
        $response->assertSessionHas('code_pin_clair');

        $user = User::query()->where('login', 'awa.kouassi')->first();

        $this->assertNotNull($user);
        $this->assertSame('Kouassi', $user->name);
        $this->assertSame(User::ROLE_AGENT, $user->role);
        $this->assertTrue(Hash::check('secret1', $user->password));
        $this->assertNotNull($user->code_pin);
    }

    public function test_creating_an_admin_redirects_to_the_administrators_list(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('utilisateurs.store'), [
            'name' => 'Traore',
            'prenom' => 'Issa',
            'login' => 'issa.traore',
            'role' => User::ROLE_ADMIN,
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
        ])->assertRedirect(route('utilisateurs.admins'));

        $this->assertDatabaseHas('users', [
            'login' => 'issa.traore',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_user_creation_requires_unique_login_and_confirmed_password(): void
    {
        $admin = User::factory()->admin()->create(['login' => 'admin']);

        $this->actingAs($admin)
            ->from(route('utilisateurs.create'))
            ->post(route('utilisateurs.store'), [
                'name' => 'Doublon',
                'login' => 'admin',
                'role' => User::ROLE_AGENT,
                'password' => 'secret1',
                'password_confirmation' => 'autre',
            ])
            ->assertRedirect(route('utilisateurs.create'))
            ->assertSessionHasErrors(['login', 'password']);

        $this->assertDatabaseMissing('users', ['name' => 'Doublon']);
    }

    public function test_non_admin_cannot_create_users(): void
    {
        $agent = User::factory()->create(['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get(route('utilisateurs.create'))
            ->assertForbidden();
    }

    public function test_admin_can_log_in_with_login_and_password(): void
    {
        User::factory()->admin()->create([
            'login' => 'admin',
            'password' => 'password',
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'admin',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_agent_can_log_in_to_their_space(): void
    {
        User::factory()->create([
            'login' => 'agent.espace',
            'password' => 'password',
            'role' => User::ROLE_AGENT,
        ]);

        $this->post(route('login.attempt'), [
            'login' => 'agent.espace',
            'password' => 'password',
        ])->assertRedirect(route('caisse.index'));

        $this->assertAuthenticated();
    }
}
