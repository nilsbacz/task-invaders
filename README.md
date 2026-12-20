# task-invaders

[![Lint](https://github.com/nilsbacz/task-invaders/actions/workflows/lint.yml/badge.svg)](https://github.com/nilsbacz/task-invaders/actions/workflows/lint.yml)
[![Coverage](https://github.com/nilsbacz/task-invaders/actions/workflows/coverage.yml/badge.svg)](https://github.com/nilsbacz/task-invaders/actions/workflows/coverage.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777bb4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8.0-000000?logo=symfony&logoColor=white)

## Docker Symfony 8.0 Setup

### Stack
- PHP 8.4 (FPM)
- Nginx
- MySQL 8.4
- MailHog (dev only)

### Quick start (dev)

From the repository root, run:

```bash
make setup
```

This builds and starts the Docker Compose stack, waits for MySQL, installs Composer and importmap dependencies, and applies pending Doctrine migrations. With the stack running, use `make apply-changes` after pulling changes or switching branches to refresh dependencies and apply new migrations.

Symfony serves development assets from `/dev-assets/` as files change. Run `make build-assets` to refresh the production asset cache and compile assets to `public/assets/`.

Services and ports:
- App: http://localhost:8080
- MailHog UI: http://localhost:8025
- MySQL: localhost:3306 (user `task-invaders`, pass `task-invaders`, db `task-invaders`)

### Production stack
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

### How the skeleton is created
On the first PHP container start, the entrypoint checks for `composer.json`. If missing, it runs:
- `composer create-project symfony/skeleton:"8.0.*" /tmp/symfony --no-install`
- Syncs the skeleton into the project root
- `composer install`

This keeps the repo clean while still generating a full Symfony 8.0 app locally.

### Notes
- The project root is mounted into the PHP and Nginx containers.
- `vendor/`, `var/`, local env files, and other build artifacts are ignored in `.gitignore`.
- Update DB creds in `docker-compose.yml`/`docker-compose.prod.yml` as needed.
- The PHP container runs as your host UID/GID (defaults to 1000/1000). Override with `UID`/`GID` env vars if needed.

### Xdebug (PhpStorm)
Xdebug is enabled in the dev PHP image and connects to your host on port 9003.

PhpStorm setup:
- Settings > PHP > Debug: listen on port 9003
- Settings > PHP > Servers: add `localhost:8080`
- set path mapping `/var/www/html` -> project root
- set idekey: PHPSTORM
- Click "Start Listening for PHP Debug Connections"

If you need to disable Xdebug temporarily:
```bash
XDEBUG_MODE=off docker compose up -d --build
```

### Common commands
```bash
# Symfony console
docker compose exec php php bin/console

# Composer
docker compose exec php composer

# Rebuild containers
docker compose up -d --build
```

## 🧠 Development notes

- **Tests**:  
  Run inside the root directory:
    ```bash
    docker compose exec php composer test
    ```
  With coverage:
    ```bash
    docker compose exec php composer test:cov
    ```

- **Code Analysis**
    ```bash
    docker compose exec php vendor/bin/phpstan analyse
    ```

    ```bash
    docker compose exec php vendor/bin/phpcbf
    ```
  
    ```bash
    docker compose exec php vendor/bin/phpcs
    ```
  
- **CSS linting** (Node.js 24)
    ```bash
    npm ci
    npm run lint:css
    ```

- **Database access**
    ```bash
    docker compose exec mysql mysql -u root -proot
    ```

- **rerun migrations locally**
    ```bash
    docker compose exec php php bin/console doctrine:database:drop --force --if-exists
    docker compose exec php php bin/console doctrine:database:create
    docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction 
    ```

- **Build production frontend assets** with the development stack running
    ```bash
    make build-assets
    ```
    Symfony writes the compiled assets to `public/assets/`. The development setup serves assets through AssetMapper.
