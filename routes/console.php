<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:create {email}', function (string $email) {
    $validator = Validator::make(
        ['email' => $email],
        ['email' => ['required', 'email', 'unique:users,email']],
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first('email'));

        return 1;
    }

    $password = Str::password(16);
    $name = Str::headline(Str::before($email, '@'));

    $user = User::query()->create([
        'name' => $name !== '' ? $name : $email,
        'email' => $email,
        'password' => $password,
    ]);

    $this->info('User created.');
    $this->line("Email: {$user->email}");
    $this->line("Password: {$password}");

    return 0;
})->purpose('Create a user with a generated password');

Artisan::command('user:reset-password {email}', function (string $email) {
    $validator = Validator::make(
        ['email' => $email],
        ['email' => ['required', 'email']],
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first('email'));

        return 1;
    }

    $user = User::query()->where('email', $email)->first();

    if (! $user instanceof User) {
        $this->error('User not found.');

        return 1;
    }

    $password = Str::password(16);
    $user->forceFill([
        'password' => $password,
        'remember_token' => Str::random(60),
    ])->save();

    $this->info('Password reset.');
    $this->line("Email: {$user->email}");
    $this->line("Password: {$password}");

    return 0;
})->purpose('Reset a user password and print the generated password');
