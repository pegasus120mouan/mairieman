<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_the_dashboard(): void
    {
        $user = User::factory()->admin()->create();

        Ticket::factory()->count(3)->create();
        Ticket::factory()->create(['status' => Ticket::STATUS_TRAITE]);
        User::factory()->count(2)->create(['role' => User::ROLE_AGENT]);
        User::factory()->caisse()->create();
        Service::factory()->count(4)->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Nombre de tickets total')
            ->assertSee('Nombre d\'agents', false)
            ->assertSee('Nombre de caisses')
            ->assertSee('Nombre de tickets traités')
            ->assertSee('Nombre de services')
            ->assertSee('Agents les plus performants')
            ->assertSee('Tickets par service')
            ->assertSee('Tickets par prestation');
    }
}
