# VPS Deployer

Веб-панель на **Laravel 12** для деплоя и управления несколькими арендными серверами
(пронумерованы 1–8, см. `config/deployer.php`).

## Стек

- PHP 8.2 / Laravel 12, очереди и кэш сессий — в БД, **SQLite** по умолчанию.
- **Redis** — кэш списка веток GitLab (см. `GitLabService`).
- **Laravel Reverb** — websockets для стрима логов.
- Frontend: **Tailwind CSS v4** + Blade + ванильный JS (`axios`, `ansi_up`), сборка через **Vite**.
- Локальное окружение — **Docker** (`docker-compose.yml`): nginx + php-fpm + reverb + vite под
  supervisord, плюс контейнер Redis.

## Быстрый старт (Docker)

Рекомендуемый способ запуска для локальной разработки. Весь код монтируется с хоста (bind-mount),
а зависимости, `.env`, ключ приложения, SQLite-база и миграции готовятся автоматически в
`entrypoint.sh` при первом старте.

1. Сгенерируйте SSH-ключ для доступа к deployer-хосту (см. раздел ниже) — без него образ
   не соберётся, т.к. ключ копируется в Dockerfile.

2. Создайте `.env` (опционально — entrypoint создаст его из `.env.example` сам):

   ```bash
   cp .env.example .env
   ```

   Затем заполните секреты деплоера в `.env`:

   ```
   DEPLOYER_VPS_HOST=deployer@deployer.vps.example.ru
   DEPLOYER_GIT_LAB_TOKEN=<ваш GitLab access token>
   DEPLOYER_GIT_LAB_URL=gitlab.example.ru
   DEPLOYER_GIT_LAB_CORE_REPO=...
   DEPLOYER_GIT_LAB_MODULES=...
   ```

3. Поднимите контейнеры:

   ```bash
   docker compose up --build
   ```

4. Откройте панель: **http://localhost:6100**

   (Vite dev-server / HMR — на порту `5173`.)

5. Регистрации в UI нет. Заведите пользователя командой внутри контейнера:

   ```bash
   docker compose exec deployer_app php artisan user:create you@example.com
   ```

   Команда выведет сгенерированный пароль. Сброс пароля — `php artisan user:reset-password {email}`.

> **Важно:** для реального деплоя нужен общий с deployer-хостом каталог `/tenant`
> (в compose это `../tenant` рядом с проектом) и валидный SSH-ключ. В чистом локальном
> чекауте deploy-действия полноценно не отработают.

## Запуск без Docker

```bash
composer setup     # install + .env + key:generate + migrate + npm install + build
composer dev       # serve + queue:listen + pail (логи) + vite — всё параллельно
php artisan reverb:start   # websockets-сервер (в отдельном процессе)
```

Полезные команды:

- `composer test` — прогнать тесты (`php artisan test`, in-memory SQLite).
- `php artisan test --filter=GitLabServiceTest` — один тест.
- `./vendor/bin/pint` — форматирование PHP (PSR-12, обязательно перед PR).
- `npm run build` — production-сборка фронтенда.

## Генерация SSH-ключа через ssh-keygen

Панель ходит на deployer-хост по ключу, который **встраивается в образ** из файла
`.docker/id_ed25519` (см. `Dockerfile` — он копируется в `/home/www-data/.ssh/id_rsa`).
Сгенерируйте пару ключей ed25519 при помощи `ssh-keygen`:

```bash
ssh-keygen -t ed25519 -N "" -C "vps-deployer" -f .docker/id_ed25519
```

Команда создаст оба файла сразу:

- `.docker/id_ed25519` — приватный ключ (права `600` выставляются автоматически);
- `.docker/id_ed25519.pub` — публичный ключ в OpenSSH-формате (`ssh-ed25519 AAAA...`).

Флаг `-N ""` задаёт пустую passphrase (ключ используется неинтерактивно из контейнера).

После генерации добавьте содержимое публичного ключа в
`authorized_keys` пользователя `deployer` на удалённом хосте.

> Оба файла (`.docker/id_ed25519`, `.docker/id_ed25519.pub`) — секреты и **не должны попадать
> в репозиторий**. Убедитесь, что они в `.gitignore`.

## Конфигурация

- Поведение деплоера (список серверов, GitLab-репозитории и URL) — в `config/deployer.php`.
- Секреты (`DEPLOYER_GIT_LAB_TOKEN`, SSH-хост и т.д.) — в `.env`.
- Креды Reverb для нового окружения генерируются через `php artisan reverb:install`
  (или задаются вручную, см. блок `REVERB_*` в `.env.example`).
