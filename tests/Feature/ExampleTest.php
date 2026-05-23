<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_the_custom_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Internal Notes System')
            ->assertSee('Login')
            ->assertSee('Register')
            ->assertDontSee('Documentation')
            ->assertDontSee('Dashboard');
    }

    public function test_authenticated_user_is_redirected_from_root_to_notes(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('notes.index'));
    }

    public function test_dashboard_redirect_is_protected_and_forwards_authenticated_users_to_notes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertRedirect(route('notes.index'));
    }
}
