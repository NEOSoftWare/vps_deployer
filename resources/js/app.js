import './bootstrap';
import { AnsiUp } from 'ansi_up';

const deployerElement = document.querySelector('#deployer-app');
const ansiUp = new AnsiUp();

if (deployerElement) {
    const configElement = document.querySelector('#deployer-config');

    if (configElement) {
        const parsedConfig = JSON.parse(configElement.textContent);
        const state = {
            activeServer: parsedConfig.activeServer,
            branches: normalizeBranches(parsedConfig.branches),
            selectedBranchIds: {},
            branchQueries: {},
            syncingServers: {},
            serverLogs: {},
            blockedServers: {},
            unlockServers: {},
            autoScroll: {},
            rootModalServer: null,
        };

        parsedConfig.servers.forEach((server) => {
            state.selectedBranchIds[server] = state.branches[0]?.id ?? null;
            state.branchQueries[server] = '';
            state.syncingServers[server] = false;
            state.serverLogs[server] = '';
            state.blockedServers[server] = false;
            state.unlockServers[server] = false;
            state.autoScroll[server] = true;
        });

        state.serverLogs[state.activeServer] = parsedConfig.activeServerLog?.log ?? '';
        state.blockedServers[state.activeServer] = Boolean(parsedConfig.activeServerLog?.block);
        state.unlockServers[state.activeServer] = Boolean(parsedConfig.activeServerLog?.unlock);

        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');
        const pickers = Array.from(document.querySelectorAll('.js-branch-picker'));
        const panels = Array.from(document.querySelectorAll('.js-server-panel'));
        const tabs = Array.from(document.querySelectorAll('.js-server-tab'));
        const consoleOutputs = Array.from(document.querySelectorAll('.js-console-output'));
        const modal = document.querySelector('[data-root-modal]');
        const rootForm = document.querySelector('[data-root-form]');
        const rootSubmitButton = document.querySelector('.js-root-submit');
        let logPollingHandle = null;

        renderTabs();
        renderPanels();
        renderPickers();
        renderConsoles();
        renderSyncActions();
        renderBlockedActions();
        renderUnlockActions();
        renderAutoscrollToggles();
        startLogPolling();

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                state.activeServer = Number(tab.dataset.serverTab);
                renderTabs();
                renderPanels();
                refreshLog(state.activeServer);
                startLogPolling();
            });
        });

        consoleOutputs.forEach((consoleElement) => {
            consoleElement.addEventListener('scroll', () => {
                const server = Number(consoleElement.dataset.console);
                const shouldAutoscroll = isScrolledToBottom(consoleElement);

                if (state.autoScroll[server] === shouldAutoscroll) {
                    return;
                }

                state.autoScroll[server] = shouldAutoscroll;
                renderAutoscrollToggles();
            });
        });

        document.addEventListener('click', (event) => {
            const target = event.target;

            if (!(target instanceof HTMLElement)) {
                return;
            }

            const pickerTrigger = target.closest('.js-branch-picker .app-select-trigger');

            if (pickerTrigger) {
                const picker = pickerTrigger.closest('.js-branch-picker');
                const menu = picker?.querySelector('.js-branch-picker-menu');

                if (menu) {
                    closeAllMenus(menu);
                    menu.classList.toggle('hidden');

                    if (!menu.classList.contains('hidden')) {
                        focusSearchInput(picker);
                    }
                }

                return;
            }

            const option = target.closest('[data-branch-option]');

            if (option instanceof HTMLElement) {
                const server = Number(option.dataset.server);
                state.selectedBranchIds[server] = option.dataset.branchOption;
                state.branchQueries[server] = '';
                renderPickers();
                closeAllMenus();
                return;
            }

            const syncButton = target.closest('.js-sync-branches');

            if (syncButton instanceof HTMLElement) {
                refreshBranches(Number(syncButton.dataset.server));
                return;
            }

            const deployButton = target.closest('.js-deploy');

            if (deployButton instanceof HTMLElement) {
                deploy(Number(deployButton.dataset.server));
                return;
            }

            const rootButton = target.closest('.js-open-root-modal');

            if (rootButton instanceof HTMLElement) {
                openRootModal(Number(rootButton.dataset.server));
                return;
            }

            const clearButton = target.closest('.js-clear-server');

            if (clearButton instanceof HTMLElement) {
                clearServer(Number(clearButton.dataset.server));
                return;
            }

            const unlockButton = target.closest('.js-unlock-action');

            if (unlockButton instanceof HTMLElement) {
                unlockServer(Number(unlockButton.dataset.server));
                return;
            }

            const autoScrollButton = target.closest('.js-autoscroll-toggle');

            if (autoScrollButton instanceof HTMLElement) {
                const server = Number(autoScrollButton.dataset.server);
                state.autoScroll[server] = !state.autoScroll[server];
                renderAutoscrollToggles();
                return;
            }

            if (target.matches('[data-root-close]') || target === modal) {
                closeRootModal();
                return;
            }

            if (!target.closest('.js-branch-picker')) {
                closeAllMenus();
            }
        });

        document.addEventListener('input', (event) => {
            const target = event.target;

            if (!(target instanceof HTMLInputElement) || !target.matches('[data-branch-search]')) {
                return;
            }

            const server = Number(target.dataset.server);
            state.branchQueries[server] = target.value;
            renderPickers();

            const picker = document.querySelector(`.js-branch-picker[data-server="${server}"]`);
            focusSearchInput(picker, target.value);
        });

        rootForm?.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!(rootForm instanceof HTMLFormElement)) {
                return;
            }

            if (rootSubmitButton instanceof HTMLButtonElement && rootSubmitButton.disabled) {
                return;
            }

            const formData = new FormData(rootForm);
            const server = Number(formData.get('server'));
            const email = String(formData.get('email') ?? '');
            const hasFillTestData = formData.get('has_fill_test_data') === '1';

            setRootSubmitState(true);

            try {
                const response = await postJson(deployerElement.dataset.createRootUrl, {
                    server,
                    email,
                    has_fill_test_data: hasFillTestData,
                });

                if (response.ok) {
                    const payload = await response.json();
                    applyLogPayload(server, payload.data);
                    closeRootModal();
                } else {
                    appendConsole(server, 'Не удалось создать root пользователя.');
                }
            } finally {
                setRootSubmitState(false);
            }
        });

        async function refreshBranches(server) {
            if (state.syncingServers[server]) {
                return;
            }

            state.syncingServers[server] = true;
            renderSyncActions();
            appendConsole(server, 'Обновление списка веток...');

            try {
                const response = await fetch(deployerElement.dataset.branchesUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    appendConsole(server, 'Не удалось обновить список веток.');
                    return;
                }

                const payload = await response.json();
                state.branches = normalizeBranches(payload.data ?? []);

                Object.keys(state.selectedBranchIds).forEach((key) => {
                    const selectedBranchId = state.selectedBranchIds[key];
                    const hasCurrent = state.branches.some((branch) => branch.id === selectedBranchId);

                    state.selectedBranchIds[key] = hasCurrent ? selectedBranchId : (state.branches[0]?.id ?? null);
                });

                renderPickers();
                appendConsole(server, 'Список веток обновлен для всех серверов.');
            } catch (error) {
                appendConsole(server, 'Не удалось обновить список веток.');
            } finally {
                state.syncingServers[server] = false;
                renderSyncActions();
            }
        }

        async function deploy(server) {
            if (state.blockedServers[server]) {
                appendConsole(server, 'Сервер заблокирован. Деплой недоступен.');
                return;
            }

            const branch = getSelectedBranch(server);

            if (!branch) {
                appendConsole(server, 'Нет выбранной ветки для деплоя.');
                return;
            }

            appendConsole(server, `Отправка деплоя для ветки ${formatBranch(branch)}...`);

            const response = await postJson(deployerElement.dataset.deployUrl, {
                server,
                branch: branch.branch,
            });

            if (response.ok) {
                const payload = await response.json();
                applyLogPayload(server, payload.data);
                return;
            }

            appendConsole(server, 'Ошибка при отправке деплоя.');
        }

        async function clearServer(server) {
            if (state.blockedServers[server]) {
                appendConsole(server, 'Сервер заблокирован. Очистка недоступна.');
                return;
            }

            appendConsole(server, 'Отправка команды очистки...');

            const response = await postJson(deployerElement.dataset.clearUrl, { server });

            if (response.ok) {
                const payload = await response.json();
                applyLogPayload(server, payload.data);
                return;
            }

            appendConsole(server, 'Ошибка при отправке очистки.');
        }

        async function unlockServer(server) {
            if (!state.unlockServers[server]) {
                appendConsole(server, 'Unlock сейчас недоступен.');
                return;
            }

            appendConsole(server, 'Отправка команды unlock...');

            const response = await postJson(deployerElement.dataset.unlockUrl, { server });

            if (response.ok) {
                const payload = await response.json();
                applyLogPayload(server, payload.data);
                return;
            }

            appendConsole(server, 'Ошибка при отправке unlock.');
        }

        function openRootModal(server) {
            if (state.blockedServers[server]) {
                appendConsole(server, 'Сервер заблокирован. Создание root пользователя недоступно.');
                return;
            }

            state.rootModalServer = server;

            if (!(rootForm instanceof HTMLFormElement) || !modal) {
                return;
            }

            rootForm.reset();
            rootForm.elements.namedItem('server').value = String(server);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRootModal() {
            state.rootModalServer = null;

            if (!modal) {
                return;
            }

            setRootSubmitState(false);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function renderTabs() {
            tabs.forEach((tab) => {
                const isActive = Number(tab.dataset.serverTab) === state.activeServer;

                tab.classList.toggle('app-tab-active', isActive);
            });
        }

        function renderPanels() {
            panels.forEach((panel) => {
                const server = Number(panel.dataset.serverPanel);
                const isActive = server === state.activeServer;

                panel.classList.toggle('hidden', !isActive);
                panel.classList.toggle('flex', isActive);
            });
        }

        function renderPickers() {
            pickers.forEach((picker) => {
                const server = Number(picker.dataset.server);
                const label = picker.querySelector('.js-branch-picker-label');
                const menu = picker.querySelector('.js-branch-picker-menu');
                const currentBranch = getSelectedBranch(server) ?? state.branches[0] ?? null;
                const query = state.branchQueries[server].trim().toLowerCase();
                const filteredBranches = state.branches.filter((branch) => matchesBranchQuery(branch, query));

                if (currentBranch) {
                    state.selectedBranchIds[server] = currentBranch.id;
                }

                if (label) {
                    label.innerHTML = currentBranch ? renderBranchLabel(currentBranch) : '<span class="text-stone-500">Нет веток</span>';
                }

                if (menu) {
                    const options = filteredBranches.length > 0
                        ? filteredBranches
                            .map((branch) => {
                                const isSelected = branch.id === state.selectedBranchIds[server];

                                return `
                                    <button
                                        type="button"
                                        class="app-select-option ${isSelected ? 'bg-white/8' : ''}"
                                        data-branch-option="${branch.id}"
                                        data-server="${server}"
                                    >
                                        <span class="min-w-0">
                                            ${renderBranchLabel(branch)}
                                        </span>
                                    </button>
                                `;
                            })
                            .join('')
                        : '<div class="rounded-2xl px-4 py-3 text-sm text-stone-500">Ничего не найдено</div>';

                    menu.innerHTML = `
                        <input
                            type="text"
                            value="${escapeAttribute(state.branchQueries[server])}"
                            placeholder="Поиск ветки"
                            class="app-select-search"
                            data-branch-search
                            data-server="${server}"
                        >
                        ${options}
                    `;
                }
            });
        }

        function renderConsoles() {
            document.querySelectorAll('.js-console-output').forEach((consoleElement) => {
                const server = Number(consoleElement.dataset.console);
                const shouldAutoscroll = state.autoScroll[server];
                const previousScrollTop = consoleElement.scrollTop;
                const logContent = state.serverLogs[server] || 'Ожидание логов...';

                consoleElement.innerHTML = ansiUp.ansi_to_html(logContent);

                if (shouldAutoscroll) {
                    consoleElement.scrollTop = consoleElement.scrollHeight;
                } else {
                    consoleElement.scrollTop = previousScrollTop;
                }
            });
        }

        function appendConsole(server, message) {
            const timestamp = new Date().toLocaleTimeString('ru-RU', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });

            const nextLine = `[${timestamp}] ${message}`;
            state.serverLogs[server] = state.serverLogs[server]
                ? `${state.serverLogs[server]}\n${nextLine}`
                : nextLine;
            renderConsoles();
        }

        function renderBlockedActions() {
            document.querySelectorAll('.js-blockable-action').forEach((button) => {
                const server = Number(button.dataset.server);
                const isBlocked = state.blockedServers[server];

                button.disabled = isBlocked;
                button.classList.toggle('cursor-not-allowed', isBlocked);
                button.classList.toggle('opacity-40', isBlocked);
            });
        }

        function renderSyncActions() {
            document.querySelectorAll('.js-sync-branches').forEach((button) => {
                const server = Number(button.dataset.server);
                const isSyncing = state.syncingServers[server];
                const icon = button.querySelector('svg');

                button.disabled = isSyncing;
                button.setAttribute('aria-busy', String(isSyncing));
                button.classList.toggle('cursor-wait', isSyncing);
                button.classList.toggle('opacity-70', isSyncing);
                icon?.classList.toggle('animate-spin', isSyncing);
            });
        }

        function renderUnlockActions() {
            document.querySelectorAll('.js-unlock-action').forEach((button) => {
                const server = Number(button.dataset.server);
                const canUnlock = state.unlockServers[server];

                button.disabled = !canUnlock;
                button.classList.toggle('cursor-not-allowed', !canUnlock);
                button.classList.toggle('opacity-40', !canUnlock);
            });
        }

        function renderAutoscrollToggles() {
            document.querySelectorAll('.js-autoscroll-toggle').forEach((toggle) => {
                const server = Number(toggle.dataset.server);
                const enabled = state.autoScroll[server];

                toggle.setAttribute('aria-checked', String(enabled));
                toggle.classList.toggle('app-toggle-on', enabled);
            });
        }

        async function refreshLog(server) {
            const response = await fetch(`${deployerElement.dataset.logUrl}?server=${server}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                appendConsole(server, 'Не удалось получить лог сервера.');
                return;
            }

            const payload = await response.json();
            applyLogPayload(server, payload.data);
        }

        function startLogPolling() {
            if (logPollingHandle) {
                window.clearInterval(logPollingHandle);
            }

            logPollingHandle = window.setInterval(() => {
                refreshLog(state.activeServer);
            }, 4000);
        }

        function getSelectedBranch(server) {
            return state.branches.find((branch) => branch.id === state.selectedBranchIds[server]) ?? null;
        }

        function closeAllMenus(exception = null) {
            document.querySelectorAll('.js-branch-picker-menu').forEach((menu) => {
                if (menu !== exception) {
                    menu.classList.add('hidden');
                }
            });
        }

        function focusSearchInput(picker, value = null) {
            if (!(picker instanceof HTMLElement)) {
                return;
            }

            window.requestAnimationFrame(() => {
                const input = picker.querySelector('[data-branch-search]');

                if (!(input instanceof HTMLInputElement)) {
                    return;
                }

                input.focus();

                if (typeof value === 'string') {
                    input.value = value;
                    input.setSelectionRange(value.length, value.length);
                }
            });
        }

        async function postJson(url, payload) {
            return fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken ?? '',
                },
                body: JSON.stringify(payload),
            });
        }

        function applyLogPayload(server, payload) {
            state.serverLogs[server] = payload?.log ?? '';
            state.blockedServers[server] = Boolean(payload?.block);
            state.unlockServers[server] = Boolean(payload?.unlock);
            renderConsoles();
            renderBlockedActions();
            renderUnlockActions();
        }

        function setRootSubmitState(isLoading) {
            if (!(rootSubmitButton instanceof HTMLButtonElement)) {
                return;
            }

            rootSubmitButton.disabled = isLoading;
            rootSubmitButton.classList.toggle('opacity-60', isLoading);
            rootSubmitButton.classList.toggle('cursor-not-allowed', isLoading);
        }
    }
}

function normalizeBranches(branches) {
    return branches.map((branch, index) => ({
        id: String(index + 1),
        branch: branch.branch,
        module: branch.module,
    }));
}

function formatBranch(branch) {
    return branch.module ? `${branch.branch} (${branch.module})` : branch.branch;
}

function renderBranchLabel(branch) {
    const module = branch.module
        ? ` <span class="text-stone-500">(${escapeHtml(branch.module)})</span>`
        : '';

    return `
        <span class="block truncate text-sm font-medium text-stone-100">
            ${escapeHtml(branch.branch)}<span class="font-normal">${module}</span>
        </span>
    `;
}

function matchesBranchQuery(branch, query) {
    if (query === '') {
        return true;
    }

    const haystack = [branch.branch, branch.module ?? '']
        .join(' ')
        .toLowerCase();

    return haystack.includes(query);
}

function escapeHtml(value) {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function escapeAttribute(value) {
    return escapeHtml(value);
}

function isScrolledToBottom(element) {
    const threshold = 8;

    return element.scrollTop + element.clientHeight >= element.scrollHeight - threshold;
}
