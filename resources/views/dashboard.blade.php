@extends('layouts.panel')

@section('title')
    {{ config('app.name') }}
@endsection

@section('panel_class')
    flex h-[calc(100vh-3rem)] max-h-[calc(100vh-3rem)] max-w-6xl flex-col overflow-hidden p-0
@endsection

@section('content')
    @php
        $deployerConfig = json_encode([
            'servers' => $servers,
            'branches' => $branches,
            'activeServer' => $activeServer,
            'activeServerLog' => $activeServerLog,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @endphp

    <div
        id="deployer-app"
        class="relative flex h-full min-h-0 flex-col"
        data-branches-url="{{ route('deployer.branches') }}"
        data-log-url="{{ route('deployer.log') }}"
        data-deploy-url="{{ route('deployer.deploy') }}"
        data-create-root-url="{{ route('deployer.create-root') }}"
        data-clear-url="{{ route('deployer.clear') }}"
        data-unlock-url="{{ route('deployer.unlock') }}"
    >
        <script id="deployer-config" type="application/json">
            {!! $deployerConfig !!}
        </script>

        <div class="flex items-center justify-between border-b border-white/10 px-6 py-5">
            <div>
                <p class="app-kicker text-left">Deployer</p>
                <h1 class="mt-2 text-2xl font-semibold text-white">Управление серверами</h1>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="app-button-secondary">
                    Выйти
                </button>
            </form>
        </div>

        <div class="border-b border-white/10 px-4 py-4">
            <div class="flex flex-wrap gap-2">
                @foreach ($servers as $server)
                    <button
                        type="button"
                        class="app-tab js-server-tab {{ $server === $activeServer ? 'app-tab-active' : '' }}"
                        data-server-tab="{{ $server }}"
                    >
                        tenant{{ $server }}.vps
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex-1 min-h-0 p-6">
            @foreach ($servers as $server)
                <section
                    class="js-server-panel h-full min-h-0 flex-col space-y-6 {{ $server === $activeServer ? 'flex' : 'hidden' }}"
                    data-server-panel="{{ $server }}"
                >
                    <div class="space-y-3">
                        <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
                            <div class="min-w-0 flex-1">
                                <p class="app-label">Ветка для деплоя</p>

                                <div class="js-branch-picker relative" data-server="{{ $server }}">
                                    <button type="button" class="app-select-trigger">
                                        <span class="js-branch-picker-label min-w-0"></span>
                                        <span class="shrink-0 text-stone-500">▼</span>
                                    </button>

                                    <div class="js-branch-picker-menu app-select-menu hidden"></div>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3 sm:flex-row">
                                <button
                                    type="button"
                                    class="app-action js-sync-branches flex items-center justify-center px-4"
                                    data-server="{{ $server }}"
                                    aria-label="Синхронизировать ветки"
                                    title="Синхронизировать ветки"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-4 w-4">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M16.023 9.348h4.992V4.356m-.936 14.292a9 9 0 0 1-15.591-2.197M2.985 19.644v-4.992h4.992m0-9.936a9 9 0 0 1 15.591 2.197"
                                        />
                                    </svg>
                                </button>
                                <button type="button" class="app-button-primary js-blockable-action sm:w-auto js-deploy" data-server="{{ $server }}">
                                    Деплой
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <button type="button" class="app-action js-blockable-action js-open-root-modal" data-server="{{ $server }}">
                                Создать root пользователя
                            </button>
                            <button type="button" class="app-action js-blockable-action js-clear-server" data-server="{{ $server }}">
                                Стереть все данные
                            </button>
                        </div>

                        <button
                            type="button"
                            class="app-action js-unlock-action sm:ml-auto"
                            data-server="{{ $server }}"
                        >
                            Unlock
                        </button>
                    </div>

                    <div class="flex min-h-0 flex-1 flex-col space-y-2">
                        <div class="flex items-center justify-between gap-4">
                            <p class="app-label mb-0">Консоль деплоя</p>

                            <label for="autoscroll-{{ $server }}" class="flex items-center gap-3 text-xs text-stone-400">
                                <span class="tracking-[0.16em] uppercase">Автоскрол</span>
                                <button
                                    type="button"
                                    id="autoscroll-{{ $server }}"
                                    role="switch"
                                    aria-checked="true"
                                    class="js-autoscroll-toggle app-toggle app-toggle-on"
                                    data-server="{{ $server }}"
                                >
                                    <span class="app-toggle-thumb"></span>
                                </button>
                            </label>
                        </div>

                        <pre class="app-console js-console-output h-full min-h-0 overflow-y-auto" data-console="{{ $server }}"></pre>
                    </div>
                </section>
            @endforeach
        </div>

        <div class="app-modal-backdrop hidden items-center justify-center p-6" data-root-modal>
            <div class="app-modal-panel">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="app-kicker text-left">Root User</p>
                        <h2 class="mt-2 text-2xl font-semibold text-white">Создать пользователя</h2>
                    </div>

                    <button type="button" class="text-xl text-stone-500 transition hover:text-white" data-root-close>
                        ×
                    </button>
                </div>

                <form class="mt-6 space-y-5" data-root-form>
                    <input type="hidden" name="server" value="">

                    <div>
                        <label for="root-email" class="app-label">Email</label>
                        <input id="root-email" name="email" type="email" required class="app-input">
                    </div>

                    <label for="has-fill-test-data" class="flex items-center gap-3 text-sm text-stone-300">
                        <input
                            id="has-fill-test-data"
                            name="has_fill_test_data"
                            type="checkbox"
                            value="1"
                            class="app-checkbox"
                        >
                        <span>Заполнить тестовыми данными</span>
                    </label>

                    <div class="flex gap-3">
                        <button type="button" class="app-action flex-1" data-root-close>
                            Отмена
                        </button>
                        <button type="submit" class="app-button-primary js-root-submit flex-1">
                            Создать
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
