@extends('layouts.panel')

@section('title')
    Login
@endsection

@section('panel_class')
    max-w-sm p-8
@endsection

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
        @csrf

        <div class="space-y-2">
            <h1 class="app-heading text-[28px] md:text-[28px]">Sign in</h1>
            <p class="app-subtitle">Введите email и пароль</p>
        </div>

        <div class="space-y-4">
            <div>
                <label for="email" class="app-label">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="app-input"
                >
            </div>

            <div>
                <label for="password" class="app-label">Пароль</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="app-input"
                >
            </div>
        </div>

        @error('email')
            <p class="app-error">{{ $message }}</p>
        @enderror

        <label for="remember" class="flex items-center gap-3 text-sm text-stone-300">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                {{ old('remember') ? 'checked' : '' }}
                class="app-checkbox"
            >
            <span>Запомнить меня</span>
        </label>

        <button type="submit" class="app-button-primary">
            Войти
        </button>
    </form>
@endsection
