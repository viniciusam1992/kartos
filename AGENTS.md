<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup


```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.

## Container Commands

`docker exec kanban_php` already runs as the web user `www-data` (the compose service sets `user: "33:33"`), so artisan/test commands can be run directly and never pollute `storage/` or `bootstrap/cache/` with root-owned files. This is what prevents the `500`/`touch(): Utime failed` in `BladeCompiler.php` (root-compiled views can't be `touch()`-ed by the PHP-FPM worker).

```sh
docker exec -e DB_DATABASE=kanban_test kanban_php php artisan test <file>
```

Only if a command MUST be elevated, run with `-u 0` and re-own afterwards (and after the command, not before):

```sh
docker exec kanban_php sh -lc 'chown -R www-data:www-data storage bootstrap/cache'
```

### Layout note

`resources/views/layouts/app.blade.php` uses a full-width `main` (no `max-w-*`) so settings pages (tags/systems/types/priorities/members) and the board share the same edge-to-edge width as the navbar. Do NOT reintroduce `mx-auto max-w-*` wrappers on those pages.
</laravel-boost-guidelines>
