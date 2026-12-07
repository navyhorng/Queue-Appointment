# QueueKH Docker Compose Setup

QueueKH includes a local development `docker-compose.yml` stack configured for `Asia/Phnom_Penh` (UTC+7).

## Services & Ports

| Service | Container | URL / Port | Purpose |
|---|---|---|---|
| `mysql` | `queuekh-mysql` | `127.0.0.1:3307` | MySQL 8.4 database (`queuekh`) with persistent `mysql_data` volume |
| `backend` | `queuekh-backend` | `http://localhost:8000` | Laravel 13 REST API (`php:8.4-cli-alpine`) |
| `frontend` | `queuekh-frontend` | `http://localhost:3000` | Nuxt 3 web app (`node:22-alpine`) |
| `phpmyadmin` | `queuekh-phpmyadmin` | `http://localhost:8080` | Web UI for inspecting MySQL tables |

## Quick Start

1. Optional: copy `.env.example` to `.env` in the repository root if you want custom ports or database credentials.
2. Start the entire stack:
   ```bash
   docker compose up -d --build
   ```
   Or start **only MySQL + phpMyAdmin** if you prefer running Laravel/Nuxt directly on your host:
   ```bash
   docker compose up -d mysql phpmyadmin
   ```
3. Run migrations and seeders inside the backend container:
   ```bash
   docker compose exec backend php artisan migrate --seed
   ```
4. Run the Laravel PHPUnit test suite:
   ```bash
   docker compose exec backend php artisan test
   ```

## Common Commands

- View logs: `docker compose logs -f backend frontend`
- Stop containers (keeps database data): `docker compose down`
- Stop and reset database volume: `docker compose down -v`
- Note: If Homebrew MySQL is running on macOS, stop it first (`mysql.server stop`) so port `3306` is free for Docker MySQL, or change `MYSQL_PORT` in `.env`.
