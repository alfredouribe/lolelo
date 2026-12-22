# Deploy en el VPS (Hostinger, Ubuntu)

> Para instalar con un agente (Claude Code) en el VPS, sigue [VPS-INSTALL.md](VPS-INSTALL.md): orden, revisiones y reglas para no tocar lo que ya corre.

Runbook para poner lolelo en producción en un VPS Ubuntu **que ya sirve otros sitios**. Cada paso
es copiar y pegar por SSH. Nada de esto modifica los sitios existentes: lolelo usa su propio usuario
de sistema, su propio pool de PHP, su propia base de datos, sus propias bases de Redis y un archivo
de Nginx nuevo.

> Ajusta el plan con la salida del **inventario** (paso 0): si algo ya está instalado, se salta su
> instalación; si el puerto 80/443 lo usa Apache en vez de Nginx, avísale al orquestador antes de
> seguir.

## Qué queda funcionando tras este deploy

Todo: landing (con SSR), prueba sin cuenta, Términos y Aviso de privacidad, login con Google, panel y
editor, widgets para OBS (`render`), sync con Riot (worker) y limpieza diaria (scheduler). Con la
*development key* de Riot funciona con límites bajos; la *production key* se pide con el sitio ya público.

## Nombres

Sin dominio todavía usamos [sslip.io](https://sslip.io): cualquier nombre que contenga la IP
resuelve a esa IP y acepta certificados de Let's Encrypt. Con IP `203.0.113.7`:

| | Ahora | Con dominio propio |
|---|---|---|
| `APP_HOST` | `lolelo.203.0.113.7.sslip.io` | `tudominio.com` |
| `RENDER_HOST` | `render.lolelo.203.0.113.7.sslip.io` | `render.tudominio.com` |

En los comandos de abajo, define las variables una vez por sesión de SSH:

```bash
export APP_HOST=lolelo.TU-IP.sslip.io
export RENDER_HOST=render.lolelo.TU-IP.sslip.io
```

---

## 0. Inventario (solo lectura)

```bash
echo "== sistema"; lsb_release -ds; uname -m; nproc; free -h | head -2; df -h / | tail -1
echo "== usuario"; whoami; id
echo "== servicios"; systemctl list-units --type=service --state=running --no-pager | grep -Ei 'nginx|apache|httpd|php|mysql|maria|postgres|redis|supervisor|docker|caddy|traefik|pm2|node' || true
echo "== puertos"; sudo ss -ltnp | awk 'NR>1{print $4, $6}'
echo "== sitios web"; ls /etc/nginx/sites-enabled /etc/apache2/sites-enabled /etc/caddy 2>/dev/null
echo "== php"; php -v 2>/dev/null | head -1; ls /etc/php 2>/dev/null; composer --version 2>/dev/null
echo "== node"; node -v 2>/dev/null; npm -v 2>/dev/null
echo "== bases de datos"; mysql --version 2>/dev/null; redis-server --version 2>/dev/null
echo "== certificados"; sudo certbot certificates 2>/dev/null | grep -E 'Certificate Name|Domains' || echo "sin certbot"
echo "== docker"; sudo docker ps --format '{{.Names}}  {{.Ports}}' 2>/dev/null || echo "sin docker"
```

## 1. Paquetes que falten

Instala **solo** lo que el inventario no mostró.

```bash
sudo apt update

# PHP 8.3 + extensiones (convive con otras versiones de PHP ya instaladas)
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd

# Composer
curl -sS https://getcomposer.org/installer | sudo php8.3 -- --install-dir=/usr/local/bin --filename=composer

# Node 22 (solo para compilar el front en cada deploy)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

# Nginx, MySQL, Redis, Supervisor, Certbot (los que falten)
sudo apt install -y nginx mysql-server redis-server supervisor certbot python3-certbot-nginx git
```

## 2. Usuario y carpeta

```bash
sudo adduser --system --group --home /home/lolelo --shell /bin/bash lolelo
sudo mkdir -p /var/www/lolelo && sudo chown lolelo:lolelo /var/www/lolelo
sudo usermod -aG lolelo www-data          # Nginx puede leer public/
sudo chmod 750 /var/www/lolelo
```

## 3. Base de datos

Genera una contraseña y guárdala (va al `.env` del paso 5):

```bash
openssl rand -base64 24
sudo mysql
```

```sql
CREATE DATABASE lolelo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lolelo'@'127.0.0.1' IDENTIFIED BY 'LA_CONTRASEÑA';
GRANT ALL PRIVILEGES ON lolelo.* TO 'lolelo'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
```

El usuario `lolelo` solo ve su base: las de tus otros sitios no se tocan.

## 4. Código (clave de despliegue de GitHub, solo lectura)

```bash
sudo -iu lolelo
ssh-keygen -t ed25519 -C "lolelo-vps-deploy" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Copia esa línea en GitHub → repo `lolelo` → **Settings → Deploy keys → Add deploy key**
(sin permiso de escritura). Después, todavía como `lolelo`:

```bash
ssh -o StrictHostKeyChecking=accept-new -T git@github.com   # debe saludar al repo
git clone -q git@github.com:alfredouribe/lolelo.git /var/www/lolelo
exit
```

## 5. `.env` de producción

```bash
sudo -iu lolelo
cd /var/www/lolelo
cp deploy/.env.production.example .env
chmod 600 .env
nano .env        # APP_URL, RENDER_DOMAIN, RIOT_API_KEY, DB_PASSWORD
```

- `APP_URL=https://$APP_HOST` y `RENDER_DOMAIN=$RENDER_HOST` (pon los valores, no las variables).
- La `RIOT_API_KEY` se pega aquí directamente; nunca en el chat ni en git.
- Si `redis-cli INFO keyspace` muestra que tus otros sitios ya usan `db2` o `db3`, cambia
  `REDIS_DB` / `REDIS_CACHE_DB` a números libres.

Primera instalación:

```bash
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php8.3 artisan key:generate --force
npm ci --no-audit --no-fund && npm run build
php8.3 artisan migrate --force
php8.3 artisan db:seed --class='Database\Seeders\TemplateSeeder' --force
php8.3 artisan optimize
exit
```

## 6. PHP-FPM (pool propio)

```bash
sudo cp /var/www/lolelo/deploy/php-fpm/lolelo.conf /etc/php/8.3/fpm/pool.d/lolelo.conf
sudo touch /var/log/php8.3-fpm-lolelo.log && sudo chown lolelo:lolelo /var/log/php8.3-fpm-lolelo.log
sudo php-fpm8.3 -t && sudo systemctl reload php8.3-fpm
ls -l /run/php/php8.3-fpm-lolelo.sock
```

## 7. Nginx

```bash
sed -e "s/APP_HOST/$APP_HOST/" -e "s/RENDER_HOST/$RENDER_HOST/" /var/www/lolelo/deploy/nginx/lolelo.conf \
  | sudo tee /etc/nginx/sites-available/lolelo >/dev/null
sudo ln -s /etc/nginx/sites-available/lolelo /etc/nginx/sites-enabled/lolelo
sudo nginx -t && sudo systemctl reload nginx
curl -sI "http://$APP_HOST" | head -1          # HTTP/1.1 200 OK
```

`nginx -t` comprueba **toda** la configuración (también la de tus otros sitios) antes de recargar:
si falla, no se recarga nada y los demás sitios siguen igual.

## 8. HTTPS

```bash
sudo certbot --nginx -d "$APP_HOST" -d "$RENDER_HOST" --redirect --agree-tos -m TU-CORREO --no-eff-email
sudo certbot renew --dry-run
```

**HTTP/2 (CR-011, Lighthouse):** certbot deja `listen 443 ssl;`. Con nginx 1.24 (Ubuntu 24.04) cámbialo a
`listen 443 ssl http2;` en los dos `server` de `/etc/nginx/sites-available/lolelo`; con nginx ≥ 1.25.1 agrega
`http2 on;`. Luego `sudo nginx -t && sudo systemctl reload nginx` y verifica con
`curl -sI --http2 "https://$APP_HOST/" | head -1` (`HTTP/2 200`).

## 9. Worker de colas, SSR y scheduler

```bash
sudo cp /var/www/lolelo/deploy/supervisor/lolelo-worker.conf /etc/supervisor/conf.d/lolelo-worker.conf
# CR-011: SSR de la landing y las páginas legales (Node, puerto local 13714)
sudo cp /var/www/lolelo/deploy/supervisor/lolelo-ssr.conf /etc/supervisor/conf.d/lolelo-ssr.conf
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status lolelo-worker:* lolelo-ssr

# Scheduler (limpieza diaria 04:30), como usuario lolelo
sudo cp /var/www/lolelo/deploy/cron /etc/cron.d/lolelo && sudo chmod 644 /etc/cron.d/lolelo
```

## 10. Verificación

```bash
curl -s -o /dev/null -w "%{http_code}\n" "https://$APP_HOST/"                       # 200
curl -s -o /dev/null -w "%{http_code}\n" "https://$APP_HOST/legal/privacy"          # 200
curl -s -o /dev/null -w "%{http_code}\n" "https://$RENDER_HOST/"                    # 404 (render solo sirve /w/…)
curl -s -o /dev/null -w "%{http_code}\n" "https://$RENDER_HOST/w/$(printf 'a%.0s' {1..32})"  # 404
curl -sI -H 'Accept-Encoding: gzip' "https://$APP_HOST/" | grep -i content-encoding  # gzip
curl -s "https://$APP_HOST/" | grep -c 'id="hero-title"'                     # 1 (SSR activo)
curl -s "https://$APP_HOST/robots.txt" | tail -1                                # Sitemap: https://…/sitemap.xml
curl -s -o /dev/null -w "%{http_code}\n" "https://$APP_HOST/llms.txt"             # 200
sudo -iu lolelo php8.3 /var/www/lolelo/artisan about --only=environment
```

En el navegador: abre `https://APP_HOST`, prueba con tu Riot ID en "Pruébalo con tu cuenta".

## Actualizar (cada deploy)

Desde tu PC: `git push origin main`. En el VPS:

```bash
sudo -iu lolelo /var/www/lolelo/deploy/deploy.sh
```

## Cambiar a dominio propio

1. DNS: registros `A` de `tudominio.com` y `render.tudominio.com` a la IP del VPS.
2. `.env`: `APP_URL` y `RENDER_DOMAIN`; luego `php8.3 artisan optimize`.
3. Repite el paso 7 con los nuevos `APP_HOST`/`RENDER_HOST` y el paso 8.
4. Google OAuth (001): redirect URI `https://tudominio.com/auth/google/callback`.

## Problemas comunes

| Síntoma | Revisa |
|---|---|
| 502 Bad Gateway | `sudo systemctl status php8.3-fpm`, socket del paso 6, `/var/log/nginx/lolelo.error.log` |
| 500 | `storage/logs/laravel-*.log`; permisos: `sudo chown -R lolelo:lolelo /var/www/lolelo` |
| Widget siempre "pending" | `sudo supervisorctl status`, `storage/logs/worker.log`, `RIOT_API_KEY` vigente |
| La landing llega sin HTML (solo `data-page`) | `sudo supervisorctl status lolelo-ssr`, `storage/logs/ssr.log`, que exista `bootstrap/ssr/ssr.js` |
| Página sin estilos | `npm run build` y que exista `public/build/manifest.json` |
