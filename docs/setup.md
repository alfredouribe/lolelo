# Configuración local

## Google OAuth (feature 001)

El único método de login es Google. Las credenciales viven solo en `.env` (nunca en git).

1. Google Cloud Console → proyecto `lolelo`.
2. Pantalla de consentimiento ("Google Auth Platform"): audiencia **Externo**, estado **Prueba**, scopes solo `openid`, `userinfo.email`, `userinfo.profile`. En modo Prueba solo entran los **usuarios de prueba** que agregues (máx. 100).
3. Cliente OAuth tipo **Aplicación web** ("lolelo local"):
   - Origen autorizado: `http://localhost:8000`
   - URI de redirección: `http://localhost:8000/auth/google/callback`
4. En `.env`:
   ```
   GOOGLE_CLIENT_ID=...
   GOOGLE_CLIENT_SECRET=...
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```
   La URI debe coincidir **exactamente** con la registrada (por eso `APP_URL=http://localhost:8000`, no `127.0.0.1`).
5. `APP_STUBS=false` para usar el login real (con stubs activos, `/auth/google/*` inicia sesión con el usuario de ejemplo y nada se guarda). Requiere MySQL arriba y `php artisan migrate`.

### Producción (pendiente)
- Agregar al cliente el origen y la URI `https://{dominio}/auth/google/callback` (o un cliente aparte).
- Para salir del modo Prueba, la pantalla de consentimiento necesita dominio propio con política de privacidad y términos (`legal.privacy`, `legal.terms` de 006).
