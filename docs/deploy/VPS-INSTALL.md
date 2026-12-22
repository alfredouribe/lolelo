# Instalación de ShowmElo en el VPS (guía para Claude Code)

Instrucciones para un agente (Claude Code) que trabaja **dentro del VPS**, con el dueño al lado. El VPS
**ya sirve otros sitios**: tiene PHP-FPM 8.3, Supervisor con programas propios, Nginx y quizá MySQL, Redis y
Node en uso. El objetivo es instalar ShowmElo **sin tocar nada de lo que ya corre**.

Los comandos de detalle están en el runbook [README.md](README.md) (pasos 0–10). Esta guía dice en qué orden
hacerlos, qué revisar antes y qué no hacer nunca.

## Datos del despliegue

| | Valor |
|---|---|
| Sitio | `showmelo.site` (`APP_HOST`) |
| Widgets para OBS | `render.showmelo.site` (`RENDER_HOST`) |
| Repositorio | `git@github.com:alfredouribe/lolelo.git`, rama `main` |
| Carpeta | `/var/www/lolelo` |
| Usuario de sistema | `lolelo` (sin sudo) |
| PHP | `php8.3` (`/usr/bin/php8.3`), pool FPM propio `lolelo` |
| Base de datos | MySQL, base y usuario `lolelo` |
| Redis | bases 2 y 3, prefijos `lolelo-` (cambiar si ya están ocupadas) |
| Procesos | Supervisor: `lolelo-worker` (2 workers de cola) y `lolelo-ssr` (Node, puerto local 13714) |
| Cron | `/etc/cron.d/lolelo` (scheduler cada minuto) |

```bash
export APP_HOST=showmelo.site
export RENDER_HOST=render.showmelo.site
```

## Reglas (no negociables)

1. **Primero inventario, después cambios.** Corre el paso 0 del runbook, más la sección "Revisiones extra" de
   abajo. Enséñale el resumen al dueño y espera su OK antes de instalar o crear cualquier cosa.
2. **Solo se crean archivos nuevos con nombre `lolelo`.** No edites ni borres configuraciones existentes en
   `/etc/nginx/sites-*`, `/etc/php/*/fpm/pool.d/`, `/etc/supervisor/conf.d/`, `/etc/cron.d/` ni bases de datos
   ajenas. Si ya existe un archivo `lolelo` en alguno de esos lugares, detente y pregunta.
3. **Recargar, nunca reiniciar servicios compartidos:**
   - Nginx: `sudo nginx -t && sudo systemctl reload nginx`. Nunca `restart` ni `stop`.
   - PHP-FPM: `sudo php-fpm8.3 -t && sudo systemctl reload php8.3-fpm`. Nunca `restart`.
   - Supervisor: solo `sudo supervisorctl reread` y `sudo supervisorctl update`, que arrancan los programas
     nuevos sin tocar los demás. Nunca `supervisorctl reload`, `restart all`, `stop all` ni
     `systemctl restart supervisor`.
   - MySQL y Redis: no se reinician ni se reconfiguran.
4. **Sin actualizaciones generales:** nada de `apt upgrade` / `apt full-upgrade`. Instala solo paquetes
   que falten, por nombre.
5. **Instalar extensiones de PHP 8.3 reinicia `php8.3-fpm`** (lo hace el paquete de apt), y eso corta un
   instante a los otros sitios. Si falta alguna extensión, pídele permiso al dueño antes, para un momento de
   poco tráfico.
6. **No cambies la versión global de Node** si otros procesos la usan (pm2, otros SSR, otros builds). Si la
   del sistema es menor a 20.19, instala Node 22 con nvm **solo para el usuario `lolelo`** (ver paso C).
7. **Secretos:** nunca muestres el `.env`, ni lo imprimas con `cat`, ni lo copies al chat. Las claves
   (`RIOT_API_KEY`, `GOOGLE_CLIENT_SECRET`, `DB_PASSWORD`) las pega el dueño con `nano`. El `.env` nunca se
   sube a git.
8. **Si algo falla, detente y reporta.** Por ejemplo: `nginx -t` falla, un puerto está ocupado, falta un
   permiso, o el DNS no apunta al VPS. No improvises cambios sobre lo existente para salir del paso.

## Revisiones extra (además del paso 0)

```bash
echo "== supervisor"; sudo supervisorctl status
echo "== pools php 8.3"; ls /etc/php/8.3/fpm/pool.d/
echo "== extensiones php 8.3"; php8.3 -m | grep -Ei 'bcmath|ctype|curl|dom|fileinfo|intl|mbstring|openssl|pdo_mysql|tokenizer|xml|zip|gd' | tr '\n' ' '; echo
echo "== composer"; composer --version 2>/dev/null || echo "sin composer"
echo "== node del sistema"; command -v node && node -v || echo "sin node"
echo "== pm2/otros node"; ps aux | grep -E '[n]ode|[p]m2' | head
echo "== puerto SSR 13714"; sudo ss -ltnp | grep ':13714' || echo "libre"
echo "== redis"; redis-cli PING; redis-cli INFO keyspace; redis-cli CONFIG GET requirepass 2>/dev/null
echo "== mysql: ¿existe lolelo?"; sudo mysql -e "SHOW DATABASES LIKE 'lolelo'; SELECT user,host FROM mysql.user WHERE user='lolelo';"
echo "== nombres lolelo ocupados"; ls /etc/nginx/sites-available/lolelo /etc/php/8.3/fpm/pool.d/lolelo.conf /etc/supervisor/conf.d/lolelo-* /etc/cron.d/lolelo /var/www/lolelo 2>/dev/null || echo "ninguno"
echo "== usuario lolelo"; id lolelo 2>/dev/null || echo "no existe"
echo "== DNS"; dig +short showmelo.site A; dig +short render.showmelo.site A; curl -s -4 ifconfig.me; echo
echo "== nginx"; nginx -v 2>&1
```

Qué hacer con lo que salga:

| Si… | Entonces |
|---|---|
| El puerto 13714 está ocupado | Elige otro libre (p. ej. 13720). Cámbialo en `INERTIA_SSR_URL` del `.env` **y** en `INERTIA_SSR_PORT` de `/etc/supervisor/conf.d/lolelo-ssr.conf` (paso F). |
| `INFO keyspace` muestra `db2` o `db3` | Usa números libres en `REDIS_DB` / `REDIS_CACHE_DB`. |
| Redis tiene `requirepass` | El dueño pone `REDIS_PASSWORD` en el `.env`. |
| El DNS no devuelve la IP del VPS | No sigas con HTTPS (paso E). El dueño debe crear registros `A` para `showmelo.site` y `render.showmelo.site` hacia la IP. Si también usa `www`, agrega un `A` para `www.showmelo.site`. |
| Falta alguna extensión PHP | Regla 5: avisa y espera permiso. Paquetes: `php8.3-{bcmath,curl,intl,mbstring,mysql,xml,zip,gd}`. |
| Node < 20.19 o ausente, y otros lo usan | Paso C con nvm. Si nadie más lo usa, se puede instalar Node 22 de NodeSource (runbook paso 1). |
| Escucha Apache en 80/443 en vez de Nginx | Detente: esta guía asume Nginx. |

## Orden de instalación

### A. Usuario, base de datos y código
Haz los pasos 2, 3 y 4 del runbook.
- En el paso 4, la clave pública de despliegue se la das al dueño. Él la agrega en GitHub (Deploy keys,
  solo lectura) y te avisa.
- La contraseña de MySQL la genera `openssl rand -base64 24`. Se la das al dueño para el `.env` y **no la
  repites después**.

### B. `.env`
Paso 5 del runbook, con `cp deploy/.env.production.example .env` y `chmod 600 .env`. Después el dueño abre
`nano .env` y llena estos valores:
- `APP_URL=https://showmelo.site`
- `RENDER_DOMAIN=render.showmelo.site`
- `DB_PASSWORD`
- `RIOT_API_KEY`
- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `INERTIA_SSR_URL`, solo si cambió el puerto
- `REDIS_*`, solo si hizo falta

Cuando termine, compruébalo **sin mostrar valores**:

```bash
sudo -iu lolelo bash -c 'cd /var/www/lolelo && grep -cE "^(APP_URL|RENDER_DOMAIN|DB_PASSWORD|RIOT_API_KEY|GOOGLE_CLIENT_ID|GOOGLE_CLIENT_SECRET)=.+" .env'   # 6
```

En el `.env` de producción **no** deben ir `RENDER_BRAND_EVERY` ni `RENDER_BRAND_SHOW`.

### C. Node para el usuario `lolelo` (solo si hace falta, regla 6)

```bash
sudo -iu lolelo bash -c 'curl -fsSL https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.3/install.sh | bash && . ~/.nvm/nvm.sh && nvm install 22 && nvm alias default 22 && node -v && dirname "$(nvm which 22)"'
```

Anota la carpeta que imprime al final (p. ej. `/home/lolelo/.nvm/versions/node/v22.x.y/bin`). Se usa en el
paso F y en `deploy.sh`:
- `deploy.sh` corre en una shell de login del usuario `lolelo`, así que nvm carga solo.
- Si `npm` no aparece en esa shell, agrega `. ~/.nvm/nvm.sh` al `~/.bashrc` de `lolelo`.

### D. Primera instalación de la app
Usa el bloque "Primera instalación" del paso 5 del runbook, como usuario `lolelo`. `npm run build` genera
tres cosas:
- el front, en `public/build`;
- el widget, en `public/build-render`;
- el bundle SSR, en `bootstrap/ssr/ssr.js`.

Comprueba que existan:

```bash
sudo -iu lolelo ls /var/www/lolelo/public/build/manifest.json /var/www/lolelo/bootstrap/ssr/ssr.js
```

### E. PHP-FPM, Nginx y HTTPS
Haz los pasos 6, 7 y 8 del runbook, con `APP_HOST` y `RENDER_HOST` definidos.
- Antes de cada recarga corre `-t`. Si falla, detente (reglas 3 y 8).
- Certbot solo modifica los dos `server` de `lolelo`.
- En el mismo paso 8 está HTTP/2: `listen 443 ssl http2;` en nginx 1.24, o `http2 on;` en nginx ≥ 1.25.1.
  Edita **solo** `/etc/nginx/sites-available/lolelo`.

### F. Supervisor, SSR y cron
Haz el paso 9 del runbook, con estos ajustes:
1. Copia los dos `.conf` y **edita la copia** en `/etc/supervisor/conf.d/lolelo-ssr.conf` si hace falta:
   - otro puerto: `INERTIA_SSR_PORT="…"`, el mismo que en `INERTIA_SSR_URL`;
   - Node de nvm: pon primero la carpeta del paso C en el `PATH` de `environment=`.
2. `sudo supervisorctl reread && sudo supervisorctl update`. Solo debe decir `lolelo-worker: added process
   group` y `lolelo-ssr: added process group`.
3. `sudo supervisorctl status lolelo-worker:* lolelo-ssr`: los tres en `RUNNING`. Los demás programas, igual
   que en el inventario.
4. El cron: `sudo cp /var/www/lolelo/deploy/cron /etc/cron.d/lolelo && sudo chmod 644 /etc/cron.d/lolelo`.

### G. Verificación
Corre el paso 10 del runbook completo. Además:

```bash
curl -s "https://$APP_HOST/sitemap.xml" | head -3            # XML con https://showmelo.site/…
curl -s "https://$APP_HOST/llms.txt" | head -3               # "# ShowmElo"
sudo supervisorctl status                                      # todo lo previo sigue RUNNING
```

Y confirma que los otros sitios del VPS siguen respondiendo igual que antes. Haz un `curl -sI` a cada
dominio de `sites-enabled` que viste en el inventario.

## Pasos que hace el dueño (fuera del VPS)

- **DNS:** registros `A` de `showmelo.site` y `render.showmelo.site` hacia la IP del VPS, antes del paso E.
- **Google Cloud Console → Credenciales → cliente OAuth:**
  - Agregar el URI de redirección `https://showmelo.site/auth/google/callback`.
  - Agregar el origen `https://showmelo.site`.
  - En la pantalla de consentimiento: dominio `showmelo.site`, página principal `https://showmelo.site`,
    privacidad `https://showmelo.site/legal/privacy` y términos `https://showmelo.site/legal/terms`.
- **Riot Developer Portal:** cuando llegue la production key, el dueño la pone en `RIOT_API_KEY` y copia los
  límites en `RIOT_APP_LIMITS`. Después:

  ```bash
  sudo -iu lolelo bash -c 'cd /var/www/lolelo && php8.3 artisan optimize && php8.3 artisan queue:restart'
  ```

## Actualizaciones posteriores

```bash
sudo -iu lolelo /var/www/lolelo/deploy/deploy.sh
```

El script hace todo esto:
- baja el código y entra en modo mantenimiento;
- instala dependencias, compila, migra y siembra los templates;
- limpia cachés;
- reinicia los workers y el SSR. Supervisor los vuelve a levantar.

No toca nada fuera de `/var/www/lolelo`.

## Reporte final al dueño

Al terminar, entrega una lista corta:
- qué se instaló (paquetes nuevos, si hubo);
- qué archivos se crearon fuera de `/var/www/lolelo`;
- el puerto SSR y las bases de Redis usadas;
- el resultado de cada verificación del paso G;
- cualquier paso que quedó pendiente y por qué.

**Sin secretos.**
