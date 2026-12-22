# Contrato — Fases 1–2 (v0.9.0)

> **Fuente de verdad ejecutable:** DTOs en [`app/Data/`](../app/Data/) y enums en [`app/Data/Enums/`](../app/Data/Enums/). Tipos TS generados en [`resources/js/types/generated.ts`](../resources/js/types/generated.ts).
> Este documento describe rutas, qué DTO usa cada una, reglas de validación, errores y rate limits. Si hay discrepancia entre este documento y un DTO, **gana el DTO** y se abre un CR para alinear el documento.

## Convenciones

- Props y JSON en `camelCase`, salvo `WidgetVariablesData` (`snake_case`, ver C-CON-3).
- Fechas ISO 8601 UTC. Nulos explícitos (`null`), nunca campos ausentes.
- Enums como strings (uniones literales en TS).
- Rutas nombradas expuestas al frontend vía Ziggy ([D-15](decisions.md#d-15)).
- Dominio principal: `APP_URL` (producción `https://showmelo.site`; local `http://lolelo.test`). Dominio de render: `RENDER_DOMAIN` (producción `render.showmelo.site`; local `render.lolelo.test`).
- Acciones Inertia (POST/PUT/PATCH/DELETE): éxito → `redirect` + flash; error de negocio → errores de validación por campo ([D-09](decisions.md#d-09)).
- Endpoints JSON: éxito 200 con el DTO; error → `ErrorData` con el status HTTP indicado; validación → 422 estándar de Laravel. *Nota de implementación:* un `Data` devuelto directamente desde un POST responde **201** (comportamiento de laravel-data); usar `response()->json($dto)` para cumplir el 200.

## Shared props (todas las páginas Inertia)

`SharedPropsData`

| Campo | Tipo | Notas |
|---|---|---|
| appName | string | |
| locale | `Locale` | `es` \| `en` |
| auth | `AuthData` | `{ user: AuthUserData \| null }` |
| flash | `FlashData` | `{ success: string \| null, error: string \| null }` (ya traducidos) |
| stubs | boolean | true si `APP_STUBS=true` (el FE muestra un banner "Datos de ejemplo") |

Además Ziggy (`ziggy`) y `errors` (bag estándar de Inertia), que no son DTOs.

## Rutas — dominio principal

| Método | URI | Nombre | Auth | Página / Respuesta | Request DTO | Feature |
|---|---|---|---|---|---|---|
| GET | `/` | `home` | — | Inertia `Landing` ← `LandingPageData`. Query opcional `?lang=es\|en`: fuerza ese idioma para la petición, por encima de la cookie, sin cambiarla (CR-011) | — | 006 |
| POST | `/try/preview` | `try.preview` | — | JSON `TryPreviewResponseData` | `TryPreviewRequestData` | 006 |
| POST | `/locale` | `locale.update` | guest | 302 → `home` + cookie `locale` (1 año); 422 si el locale no es válido | `UpdateLocaleData` `{ locale: Locale }` | 006 (CR-007) |
| GET | `/legal/terms` | `legal.terms` | — | Inertia `Legal/Terms` (sin props propias) | — | 006 |
| GET | `/legal/privacy` | `legal.privacy` | — | Inertia `Legal/Privacy` (sin props propias) | — | 006 |
| GET | `/robots.txt` | `seo.robots` | — | `text/plain`: permite lo público (también rastreadores de IA), excluye `/dashboard`, `/widgets`, `/profile`, `/auth`; enlaza el sitemap | — | 006 (CR-011) |
| GET | `/sitemap.xml` | `seo.sitemap` | — | `application/xml`: `home` en es/en con `hreflang` y las páginas legales | — | 006 (CR-011) |
| GET | `/llms.txt` | `seo.llms` | — | `text/plain` (Markdown, formato llmstxt.org): qué es el producto, cómo se usa, preguntas frecuentes y enlaces | — | 006 (CR-011) |
| GET | `/auth/google/redirect` | `auth.google.redirect` | guest | 302 → Google | — | 001 |
| GET | `/auth/google/callback` | `auth.google.callback` | guest | 302 → `dashboard` (o `intended`) | — | 001 |
| POST | `/logout` | `logout` | ✔ | 302 → `home` | — | 001 |
| GET | `/dashboard` | `dashboard` | ✔ | Inertia `Dashboard/Index` ← `DashboardPageData` | — | 001/004 |
| GET | `/profile` | `profile.edit` | ✔ | Inertia `Profile/Edit` ← `ProfilePageData` | — | 001 |
| PATCH | `/profile` | `profile.update` | ✔ | 302 back + flash | `ProfileUpdateData` | 001 |
| DELETE | `/profile` | `profile.destroy` | ✔ | 302 → `home` | `ProfileDeleteData` | 001 |
| GET | `/players/lookup` | `players.lookup` | ✔ | JSON `PlayerLookupData` | query `PlayerLookupQueryData` | 004 |
| GET | `/widgets/create` | `widgets.create` | ✔ | Inertia `Widgets/Create` ← `WidgetFormPageData` (`widget: null`) | — | 004 |
| POST | `/widgets` | `widgets.store` | ✔ | 302 → `widgets.edit` + flash | `WidgetUpsertData` | 004 |
| GET | `/widgets/{widget}/edit` | `widgets.edit` | ✔ | Inertia `Widgets/Edit` ← `WidgetFormPageData` | — | 004 |
| PUT | `/widgets/{widget}` | `widgets.update` | ✔ | 302 back + flash | `WidgetUpsertData` | 004 |
| DELETE | `/widgets/{widget}` | `widgets.destroy` | ✔ | 302 → `dashboard` + flash | — | 004 |
| POST | `/widgets/{widget}/sync` | `widgets.sync` | ✔ | 302 back + flash | — | 003 |
| POST | `/widgets/{widget}/token` | `widgets.token.regenerate` | ✔ | 302 back + flash | — | 005 |
| POST | `/widgets/preview` | `widgets.preview` | ✔ | JSON `CustomPreviewData` | `CustomPreviewRequestData` | 007 |
| GET | `/widgets/{widget}/revisions/{revision}` | `widgets.revisions.show` | ✔ | JSON `CodeRevisionData` | — | 007 |

`{widget}` = uuid, con `WidgetPolicy`: widget ajeno → **404**. Desde CR-002 no hay rutas de "cuentas Riot": el jugador se elige dentro del widget por Riot ID + plataforma.

## Rutas — dominio `render`

Sin sesión, sin CSRF, sin Inertia. CSP estricta (ver 005).

| Método | URI | Nombre | Respuesta | Feature |
|---|---|---|---|---|
| GET | `/w/{token}` | `render.show` | HTML (Blade) con `WidgetRenderData` embebido en `<script id="widget-data" type="application/json">` + entry `render` | 005 |
| GET | `/w/{token}/data` | `render.data` | JSON `WidgetRenderData` | 005 |

Token inexistente → 404 (HTML mínimo transparente en `show`, `ErrorData{code: WIDGET_NOT_FOUND}` en `data`).

## DTOs

### Comunes

- **`AuthUserData`** `{ id: number, name: string, email: string, avatarUrl: string|null, locale: Locale }`
- **`AuthData`** `{ user: AuthUserData|null }`
- **`FlashData`** `{ success: string|null, error: string|null }`
- **`SharedPropsData`** — ver arriba.
- **`PlatformOptionData`** `{ value: Platform, label: string, region: RiotRegion }` — `label` traducido, p. ej. "Latinoamérica Norte (LA1)".
- **`LimitsData`** `{ maxWidgets: number, widgetsCount: number }`
- **`ErrorData`** `{ code: ErrorCode, message: string, retryAfter: number|null }`

### 001 — Auth / perfil

- **`ProfilePageData`** `{ user: AuthUserData, locales: Locale[] }`
- **`ProfileUpdateData`** (request) `{ name: string (1..60), locale: Locale }`
- **`ProfileDeleteData`** (request) `{ confirmation: string }` — debe ser exactamente el email del usuario.

### Jugadores (CR-002, antes "002 — Cuentas Riot")

- **`PlayerData`** — el jugador que sigue un widget. Solo se envía al dueño del widget, nunca en el dominio render.

| Campo | Tipo | Notas |
|---|---|---|
| riotId | string | `gameName#tagLine` |
| gameName | string | Casing canónico de Riot |
| tagLine | string | Sin `#` |
| platform | `Platform` | |
| region | `RiotRegion` | |
| level | number\|null | |
| iconUrl | string\|null | Data Dragon versionado |
| lastSyncedAt | string\|null | |
| lastSyncError | `ErrorCode`\|null | |

- **`PlayerLookupQueryData`** (query de `players.lookup`)
  - `gameName`: string, requerido, 3..16 caracteres, se recorta.
  - `tagLine`: string, requerido, 2..5 caracteres alfanuméricos Unicode (`/^[\p{L}\p{N}]{2,5}$/u`), se acepta con o sin `#` inicial.
  - `platform`: `Platform`, requerido.
  - `queue`: `Queue`, requerido.
  - `locale`: `Locale`\|null — idioma de las etiquetas; por defecto el del usuario.
- **`PlayerLookupData`** `{ player: PlayerData, status: WidgetStatus, variables: WidgetVariablesData|null }` — misma semántica de caché que el render, sin actualizar `last_viewed_at`. Crea o actualiza la fila en `players` (caché).
  - Errores JSON: 404 `RIOT_ACCOUNT_NOT_FOUND` (Riot ID inexistente o sin invocador en esa plataforma), 429 `RATE_LIMITED`, 503 `RIOT_UNAVAILABLE` / `RIOT_RATE_LIMITED`.

### 003 — Datos Riot

#### `WidgetVariablesData`

**Claves en `snake_case`** — son la lista blanca del motor de templates (§6 del brief). Calculadas en backend.

| Clave | Tipo | Ejemplo | Notas |
|---|---|---|---|
| summoner_name | string | `"Faker"` | = gameName |
| tag_line | string | `"KR1"` | |
| riot_id | string | `"Faker#KR1"` | |
| level | number\|null | `512` | |
| icon_url | string\|null | URL Data Dragon | |
| tier | `Tier`\|null | `"PLATINUM"` | null = sin clasificar |
| division | `Division`\|null | `"IV"` | null en Master+ o sin clasificar |
| lp | number\|null | `57` | |
| rank_label | string | `"Platino IV"` | Traducido según `config.locale`. Sin clasificar → `"Sin clasificar"`. Master+ → `"Maestro"` |
| emblem_url | string\|null | URL CommunityDragon | |
| wins | number | `120` | |
| losses | number | `98` | |
| games | number | `218` | wins + losses |
| winrate | number\|null | `55.0` | Porcentaje 0–100 con 1 decimal; null si games = 0 |
| queue_label | string | `"Solo/Dúo"` | Traducido |
| streak | number | `3` / `-2` | Con signo; 0 si no hay datos. Excluye remakes |
| streak_type | `StreakType`\|null | `"win"` | null si streak = 0 |
| session_wins | number\|null | `null` | Fase 2 (010). Siempre null en Fase 1 |
| session_losses | number\|null | `null` | Ídem |
| session_lp_delta | number\|null | `null` | Ídem |
| updated_at | string\|null | ISO | Momento del último sync exitoso |

### 004 — Widgets y templates

- **`WidgetColorsData`** `{ text, accent, background, win, loss }` — cada uno hex `#RRGGBB` o `#RRGGBBAA`.
- **`WidgetConfigData`**

| Campo | Tipo | Validación |
|---|---|---|
| visibleFields | `WidgetField[]` | 1..10 elementos, sin repetidos; orden = orden de pintado donde el template lo permita |
| colors | `WidgetColorsData` | |
| fontFamily | `FontFamily` | |
| size | `WidgetSize` | `sm` \| `md` \| `lg` \| `xl` |
| align | `TextAlign` | `left` \| `center` \| `right` |
| transparentBackground | boolean | true → se ignora `colors.background` |
| locale | `Locale` | Idioma de etiquetas del widget |
| nameScale | integer | 50..150, múltiplo de 5; por defecto 100 (falta en JSON guardado → 100). Escala del Riot ID en plantillas *(CR-009, v0.8.0)* |

- **`TemplateSummaryData`** `{ slug: TemplateSlug, name: string, description: string|null, version: number, defaultConfig: WidgetConfigData }`
- **`WidgetSummaryData`** `{ id: string, name: string, mode: WidgetMode, templateSlug: TemplateSlug|null, templateName: string|null, player: PlayerData, queue: Queue, isActive: boolean, publicUrl: string, lastViewedAt: string|null, updatedAt: string }`
- **`WidgetDetailData`** `{ id: string, name: string, mode: WidgetMode, templateSlug: TemplateSlug|null, player: PlayerData, queue: Queue, config: WidgetConfigData, customHtml: string|null, customCss: string|null, codeRevision: number, isActive: boolean, publicUrl: string, createdAt: string, updatedAt: string }` — `customHtml`/`customCss` son los **originales** del usuario (CR-004).
- **`WidgetOptionsData`** `{ queues: Queue[], fields: WidgetField[], fonts: FontFamily[], sizes: WidgetSize[], aligns: TextAlign[], locales: Locale[] }`
- **`WidgetFormPageData`** `{ widget: WidgetDetailData|null, templates: TemplateSummaryData[], platforms: PlatformOptionData[], defaultPlatform: Platform, options: WidgetOptionsData, limits: LimitsData, customCodeEnabled: boolean, starters: CodeStarterData[], revisions: CodeRevisionSummaryData[], templateVariables: TemplateVariableDocData[], templateFilters: TemplateFilterDocData[] }` — los 5 últimos, CR-004 (007).
- **`DashboardPageData`** `{ widgets: WidgetSummaryData[], limits: LimitsData }`
- **`WidgetUpsertData`** (request)
  - `name`: string 1..60.
  - `gameName`, `tagLine`, `platform`: el jugador, con las mismas reglas que `PlayerLookupQueryData`. Se resuelve al guardar (usa la caché si se acaba de buscar). Errores: `gameName` ← `RIOT_ACCOUNT_NOT_FOUND`; `platform` ← existe pero sin invocador en esa plataforma; general `riot` ← `RIOT_RATE_LIMITED`, `RIOT_UNAVAILABLE`.
  - `mode`: `WidgetMode`, default `template` (CR-004).
  - `templateSlug`: `TemplateSlug`; requerido solo si `mode = template`.
  - `customHtml`, `customCss`: string ≤ 50 KB; requeridos si `mode = custom`. Errores de compilación (008/009) → 422 con `errors.customHtml` / `errors.customCss` = mensajes `L{línea}:C{columna} {mensaje}`. Warnings → se guarda y el flash los cuenta. Interruptor apagado → error general `widget` ← `CUSTOM_CODE_DISABLED`.
  - `queue`: `Queue`.
  - `config`: `WidgetConfigData` (validación anidada, errores con clave `config.colors.text`, etc.).
  - `isActive`: boolean.
  - Error general `widget` ← `WIDGET_LIMIT_REACHED` (solo en store).

### 005 — Render público

- **`WidgetRenderData`**

| Campo | Tipo | Notas |
|---|---|---|
| templateSlug | `TemplateSlug`\|null | null solo en Fase 2 (custom) |
| templateVersion | number | |
| config | `WidgetConfigData` | |
| status | `WidgetStatus` | ver abajo |
| variables | `WidgetVariablesData`\|null | null si `pending` o `disabled` |
| pollIntervalSeconds | number | 30..60 normal; 5 si `pending`; 300 si `disabled` |
| serverTime | string | Para cálculos relativos ("hace 2 min") |
| customHtml | string\|null | Solo widgets custom (CR-004): body ya renderizado y re-sanitizado (009). Null si `pending`/`disabled` |
| customCss | string\|null | Solo widgets custom y solo en `render.show` (en `render.data` siempre null) |
| customHash | string\|null | sha1 de `customHtml`; el cliente solo reemplaza el iframe si cambió |
| brand | `RenderBrandData` | CR-008: `{ name: string, host: string, everySeconds: int, showSeconds: int }` — `APP_NAME`, host de `APP_URL` sin esquema ni `www.`, y el ritmo de la firma (`RENDER_BRAND_EVERY` 300, `RENDER_BRAND_SHOW` 3) |

Widget custom: `templateSlug = null` y `templateVersion = code_revision` (cambia al guardar código → el Browser Source se recarga, como en 005).

`WidgetStatus`: `ok` (caché fresca) · `stale` (caché vencida, sync encolado) · `pending` (sin datos aún) · `unavailable` (Riot falló y no hay caché) · `disabled` (`is_active = false`).

### 007–009 — Modo código (CR-004)

- **`WidgetMode`** `'template' | 'custom'`.
- **`CustomPreviewRequestData`** (JSON body) `{ html: string ≤ 50 KB, css: string ≤ 50 KB, locale: Locale, source: 'sample' | 'player', sample: 'ranked' | 'apex' | 'unranked' | 'losing' | null, gameName: string|null, tagLine: string|null, platform: Platform|null, queue: Queue|null }` — `sample` requerido si `source = sample`; Riot ID + plataforma + cola si `source = player` (mismas reglas que `PlayerLookupQueryData`).
- **`CustomPreviewData`** `{ html: string|null, css: string|null, diagnostics: CodeDiagnosticData[], variables: WidgetVariablesData }` — con errores de compilación responde **200** con `html: null` y los diagnósticos (la preview no es un guardado). Errores: 404 `RIOT_ACCOUNT_NOT_FOUND` (source player), 429 `RATE_LIMITED`, 503 `CUSTOM_CODE_DISABLED`.
- **`CodeDiagnosticData`** `{ severity: 'error' | 'warning', source: 'html' | 'css', line: number, column: number, code: string, message: string }` — línea y columna 1-based; `message` ya traducido.
- **`CodeStarterData`** `{ slug: TemplateSlug, name: string, html: string, css: string }`
- **`CodeRevisionSummaryData`** `{ id: number, createdAt: string, sizeBytes: number }`
- **`CodeRevisionData`** `{ id: number, createdAt: string, html: string, css: string }` — revisión de otro widget → 404.
- **`TemplateVariableDocData`** `{ name: string, type: 'string' | 'number' | 'boolean' | 'url' | 'datetime', nullable: boolean, description: string, example: string }`
- **`TemplateFilterDocData`** `{ name: string, signature: string, description: string, example: string }`

### 006 — Landing

- **`LandingPageData`** `{ platforms: PlatformOptionData[], defaultPlatform: Platform, templates: TemplateSummaryData[], sampleVariables: WidgetVariablesData }`
- **`TryPreviewRequestData`** (JSON body) `{ gameName, tagLine, platform, queue: Queue, templateSlug: TemplateSlug }` — mismas reglas de Riot ID que `PlayerLookupQueryData`. No crea filas en `players`.
- **`TryPreviewResponseData`** `{ templateSlug: TemplateSlug, config: WidgetConfigData, variables: WidgetVariablesData }`
  - Errores: 404 `RIOT_ACCOUNT_NOT_FOUND`, 429 `RATE_LIMITED` (con `retryAfter`), 503 `RIOT_UNAVAILABLE` / `RIOT_RATE_LIMITED`.

## Enums

| Enum | Valores |
|---|---|
| `Locale` | `es`, `en` |
| `Platform` | `LA1`, `LA2`, `NA1`, `BR1`, `EUW1`, `EUN1`, `TR1`, `RU`, `ME1`, `KR`, `JP1`, `OC1`, `SG2`, `TW2`, `VN2` |
| `RiotRegion` | `americas`, `europe`, `asia`, `sea` |
| `Queue` | `RANKED_SOLO_5x5`, `RANKED_FLEX_SR` |
| `Tier` | `IRON`, `BRONZE`, `SILVER`, `GOLD`, `PLATINUM`, `EMERALD`, `DIAMOND`, `MASTER`, `GRANDMASTER`, `CHALLENGER` |
| `Division` | `I`, `II`, `III`, `IV` |
| `StreakType` | `win`, `loss` |
| `TemplateSlug` | `compact-line`, `card`, `badge-only`, `vertical`, `neon`, `esports`, `glass`, `split` (CR-005), `clockwork`, `abyss`, `stripes`, `forge`, `circuit`, `spectral` (CR-006) |
| `WidgetField` | `icon`, `riot_id`, `level`, `emblem`, `rank`, `lp`, `wins_losses`, `winrate`, `streak`, `queue_label` |
| `FontFamily` | `inter`, `montserrat`, `poppins`, `roboto_mono`, `bebas_neue` |
| `WidgetSize` | `sm`, `md`, `lg`, `xl` |
| `TextAlign` | `left`, `center`, `right` |
| `WidgetStatus` | `ok`, `stale`, `pending`, `unavailable`, `disabled` |
| `WidgetMode` | `template`, `custom` |
| `ErrorCode` | ver abajo |

### `ErrorCode`

| Código | HTTP (JSON) | Significado |
|---|---|---|
| `VALIDATION_FAILED` | 422 | Uso interno; en JSON se usa el 422 estándar |
| `UNAUTHENTICATED` | 401 | Endpoint JSON sin sesión |
| `RATE_LIMITED` | 429 | Rate limit propio |
| `WIDGET_NOT_FOUND` | 404 | Token inválido/regenerado |
| `RIOT_ACCOUNT_NOT_FOUND` | 404 | Riot ID inexistente o sin invocador en la plataforma |
| `WIDGET_LIMIT_REACHED` | — | Bag de validación |
| `RIOT_RATE_LIMITED` | 503 | Nuestro cupo con Riot agotado |
| `RIOT_UNAVAILABLE` | 503 | Riot 5xx/timeout |
| `CUSTOM_CODE_DISABLED` | 503 | Interruptor global del modo código apagado (CR-004) |
| `TEMPLATE_INVALID` | — | Uso interno: compilación con errores (los detalles van en `CodeDiagnosticData`) |

## Rate limits

Definidos con `RateLimiter::for()` en `AppServiceProvider`. Respuesta 429: Inertia → flash error + `back()`; JSON → `ErrorData{code: RATE_LIMITED, retryAfter}`.

| Limiter | Aplica a | Límite |
|---|---|---|
| `render` | `render.show`, `render.data` | 30/min por IP+token |
| `try-preview` | `try.preview` | 5/min y 30/día por IP |
| `widgets-sync` | `widgets.sync` | 1/min por jugador |
| `players-lookup` | `players.lookup` | 30/min por usuario |
| `widgets-preview` | `widgets.preview` | 60/min por usuario |
| `web` | resto autenticado | 120/min por usuario |
| `oauth` | `auth.google.*` | 20/min por IP |

## Stubs (`APP_STUBS=true`)

`routes/stubs.php` registra las **mismas URIs y nombres** que las rutas reales para las páginas Inertia y endpoints JSON, devolviendo fixtures de `app/Data/Fixtures/`. Las acciones (POST/PUT/DELETE) en modo stub redirigen con flash de éxito sin persistir. Login en modo stub: `GET /auth/google/redirect` autentica directamente al usuario fixture. Nunca se cargan si `APP_ENV=production`.

Fixtures disponibles:

| Clase | Métodos |
|---|---|
| `SharedFixtures` | `authUser()`, `shared(?bool $guest)`, `platforms()`, `limits()` |
| `PlayerFixtures` | `kaiser()`, `smurf()`, `lookup(case, WidgetStatus)`, `withRiotId(lookup, gameName, tagLine, Platform)` — stub de `players.lookup`: `?case=ranked\|master\|unranked\|losingStreak`, `?status=…`, `gameName=notfound` → 404 |
| `VariablesFixtures` | `ranked()`, `master()`, `unranked()`, `losingStreak()` |
| `TemplateFixtures` | `all()`, `get(TemplateSlug)`, `defaultConfig(TemplateSlug)` — **referencia del seeder** |
| `WidgetFixtures` | `detail()`, `summaries()`, `options()`, `createPage()`, `editPage()`, `dashboard()`, `emptyDashboard()`, `render(WidgetStatus)` |
| `LandingFixtures` | `page()`, `tryPreview()` |
| `ProfileFixtures` | `page()` |
