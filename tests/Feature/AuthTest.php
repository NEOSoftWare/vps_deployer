<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_is_available_for_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('name="email"', escape: false);
        $response->assertSee('name="remember"', escape: false);
        $response->assertDontSee('register', escape: false);
        $response->assertDontSee('forgot', escape: false);
    }

    public function test_user_can_authenticate_with_email_and_password(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@example.com',
            'password' => 'secret-pass',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'operator@example.com',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_authenticate_with_remember_me_enabled(): void
    {
        $user = User::factory()->create([
            'email' => 'remembered@example.com',
            'password' => 'secret-pass',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'remembered@example.com',
            'password' => 'secret-pass',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->getRememberToken());
    }

    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'operator@example.com',
            'password' => 'secret-pass',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'operator@example.com',
            'password' => 'invalid-pass',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
