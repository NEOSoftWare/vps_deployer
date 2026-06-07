<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_user_with_generated_password(): void
    {
        $this->artisan('user:create test@example.com')
            ->expectsOutput('User created.')
            ->expectsOutput('Email: test@example.com')
            ->expectsOutputToContain('Password: ')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'test@example.com')->first();

        $this->assertNotNull($user);
        $this->assertNotEmpty($user->password);
        $this->assertNotSame('test@example.com', $user->password);
    }

    public function test_it_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $this->artisan('user:create test@example.com')
            ->expectsOutput('The email has already been taken.')
            ->assertExitCode(1);
    }
}
