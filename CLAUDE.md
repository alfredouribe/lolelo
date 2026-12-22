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

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Producción (VPS)

## Al cambiar claves del `.env`

La configuración está en caché: un cambio en `.env` (`RIOT_API_KEY`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, etc.) **no se aplica** hasta correr estos dos comandos:

```sh
sudo -iu lolelo php /var/www/lolelo/artisan optimize
sudo -iu lolelo php /var/www/lolelo/artisan queue:restart
```

- La *development key* de Riot caduca cada 24 horas: al renovarla, repite los dos comandos. Si no, los widgets dejan de actualizarse.
- Con la *production key*, copia también sus límites en `RIOT_APP_LIMITS`.
- Nunca muestres los valores del `.env` ni los subas a git.

Después haz commit y push a main. Para actualizar el VPS, de preferencia en horas de poco tráfico, corre allá:

sudo -iu lolelo /var/www/lolelo/deploy/deploy.sh