<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResetUserPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_resets_user_password_and_prints_generated_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => 'old-password',
        ]);

        $this->artisan('user:reset-password test@example.com')
            ->expectsOutput('Password reset.')
            ->expectsOutput('Email: test@example.com')
            ->expectsOutputToContain('Password: ')
            ->assertExitCode(0);

        $user->refresh();

        $this->assertFalse(Hash::check('old-password', $user->password));
        $this->assertNotEmpty($user->remember_token);
    }

    public function test_it_rejects_unknown_user_email(): void
    {
        $this->artisan('user:reset-password missing@example.com')
            ->expectsOutput('User not found.')
            ->assertExitCode(1);
    }
}
