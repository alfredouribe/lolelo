# Contrato — Fase 1 (v0.1.0)

> **Fuente de verdad ejecutable:** DTOs en [`app/Data/`](../app/Data/) y enums en [`app/Data/Enums/`](../app/Data/Enums/). Tipos TS generados en [`resources/js/types/generated.ts`](../resources/js/types/generated.ts).
> Este documento describe rutas, qué DTO usa cada una, reglas de validación, errores y rate limits. Si hay discrepancia entre este documento y un DTO, **gana el DTO** y se abre un CR para alinear el documento.

## Convenciones

- Props y JSON en `camelCase`, salvo `WidgetVariablesData` (`snake_case`, ver C-CON-3).
- Fechas ISO 8601 UTC. Nulos explícitos (`null`), nunca campos ausentes.
- Enums como strings (uniones literales en TS).
- Rutas nombradas expuestas al frontend vía Ziggy ([D-15](decisions.md#d-15)).
- Dominio principal: `APP_URL` (p. ej. `https://lolelo.test`). Dominio de render: `RENDER_DOMAIN` (p. ej. `render.lolelo.test`).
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
| GET | `/` | `home` | — | Inertia `Landing` ← `LandingPageData` | — | 006 |
| POST | `/try/preview` | `try.preview` | — | JSON `TryPreviewResponseData` | `TryPreviewRequestData` | 006 |
| GET | `/legal/terms` | `legal.terms` | — | Inertia `Legal/Terms` (sin props propias) | — | 006 |
| GET | `/legal/privacy` | `legal.privacy` | — | Inertia `Legal/Privacy` (sin props propias) | — | 006 |
| GET | `/auth/google/redirect` | `auth.google.redirect` | guest | 302 → Google | — | 001 |
| GET | `/auth/google/callback` | `auth.google.callback` | guest | 302 → `dashboard` (o `intended`) | — | 001 |
| POST | `/logout` | `logout` | ✔ | 302 → `home` | — | 001 |
| GET | `/dashboard` | `dashboard` | ✔ | Inertia `Dashboard/Index` ← `DashboardPageData` | — | 001/004 |
| GET | `/profile` | `profile.edit` | ✔ | Inertia `Profile/Edit` ← `ProfilePageData` | — | 001 |
| PATCH | `/profile` | `profile.update` | ✔ | 302 back + flash | `ProfileUpdateData` | 001 |
| DELETE | `/profile` | `profile.destroy` | ✔ | 302 → `home` | `ProfileDeleteData` | 001 |
| GET | `/riot-accounts` | `riot-accounts.index` | ✔ | Inertia `RiotAccounts/Index` ← `RiotAccountsPageData` | — | 002 |
| POST | `/riot-accounts` | `riot-accounts.store` | ✔ | 302 back + flash | `LinkRiotAccountData` | 002 |
| DELETE | `/riot-accounts/{riotAccount}` | `riot-accounts.destroy` | ✔ | 302 back + flash | — | 002 |
| POST | `/riot-accounts/{riotAccount}/verification` | `riot-accounts.verification.start` | ✔ | 302 back + flash | — | 002 |
| POST | `/riot-accounts/{riotAccount}/verification/check` | `riot-accounts.verification.check` | ✔ | 302 back + flash | — | 002 |
| POST | `/riot-accounts/{riotAccount}/sync` | `riot-accounts.sync` | ✔ | 302 back + flash | — | 003 |
| GET | `/riot-accounts/{riotAccount}/variables` | `riot-accounts.variables` | ✔ | JSON `VariablesPreviewData` | query `VariablesPreviewQueryData` | 003/004 |
| GET | `/widgets/create` | `widgets.create` | ✔ | Inertia `Widgets/Create` ← `WidgetFormPageData` (`widget: null`) | — | 004 |
| POST | `/widgets` | `widgets.store` | ✔ | 302 → `widgets.edit` + flash | `WidgetUpsertData` | 004 |
| GET | `/widgets/{widget}/edit` | `widgets.edit` | ✔ | Inertia `Widgets/Edit` ← `WidgetFormPageData` | — | 004 |
| PUT | `/widgets/{widget}` | `widgets.update` | ✔ | 302 back + flash | `WidgetUpsertData` | 004 |
| DELETE | `/widgets/{widget}` | `widgets.destroy` | ✔ | 302 → `dashboard` + flash | — | 004 |
| POST | `/widgets/{widget}/token` | `widgets.token.regenerate` | ✔ | 302 back + flash | — | 005 |

`{riotAccount}` = id numérico; `{widget}` = uuid. Ambos con Policy: recurso ajeno → **404**.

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
- **`LimitsData`** `{ maxWidgets: number, maxRiotAccounts: number, widgetsCount: number, riotAccountsCount: number }`
- **`ErrorData`** `{ code: ErrorCode, message: string, retryAfter: number|null }`

### 001 — Auth / perfil

- **`ProfilePageData`** `{ user: AuthUserData, locales: Locale[] }`
- **`ProfileUpdateData`** (request) `{ name: string (1..60), locale: Locale }`
- **`ProfileDeleteData`** (request) `{ confirmation: string }` — debe ser exactamente el email del usuario.

### 002 — Cuentas Riot

- **`RiotAccountData`**

| Campo | Tipo | Notas |
|---|---|---|
| id | number | |
| gameName | string | Casing canónico de Riot |
| tagLine | string | Sin `#` |
| riotId | string | `gameName#tagLine` |
| platform | `Platform` | |
| region | `RiotRegion` | |
| level | number\|null | |
| iconUrl | string\|null | Data Dragon versionado |
| verifiedAt | string\|null | |
| verification | `RiotAccountVerificationData`\|null | Verificación en curso |
| canVerify | boolean | false si otro usuario ya verificó ese puuid |
| lastSyncedAt | string\|null | |
| lastSyncError | `ErrorCode`\|null | |
| widgetsCount | number | Para el aviso al borrar |

- **`RiotAccountVerificationData`** `{ iconId: number, iconUrl: string, requestedAt: string, expiresAt: string }`
- **`RiotAccountSummaryData`** `{ id: number, riotId: string, platform: Platform, verified: boolean, iconUrl: string|null }`
- **`RiotAccountsPageData`** `{ accounts: RiotAccountData[], platforms: PlatformOptionData[], limits: LimitsData }`
- **`LinkRiotAccountData`** (request)
  - `gameName`: string, requerido, 3..16 caracteres, se recorta.
  - `tagLine`: string, requerido, 2..5 caracteres alfanuméricos Unicode (`/^[\p{L}\p{N}]{2,5}$/u`), se acepta con o sin `#` inicial.
  - `platform`: `Platform`, requerido.
  - Errores (bag): `gameName` ← `RIOT_ACCOUNT_NOT_FOUND`, `RIOT_ACCOUNT_ALREADY_LINKED`; `platform` ← cuenta existe pero sin invocador en esa plataforma; general (`riot`) ← `RIOT_RATE_LIMITED`, `RIOT_UNAVAILABLE`, `RIOT_ACCOUNT_LIMIT_REACHED`.

### 003 — Datos Riot

- **`VariablesPreviewQueryData`** (query) `{ queue: Queue, locale: Locale|null }`
- **`VariablesPreviewData`** `{ status: WidgetStatus, variables: WidgetVariablesData|null }` — misma semántica de caché que el render, pero sin actualizar `last_viewed_at`.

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

- **`TemplateSummaryData`** `{ slug: TemplateSlug, name: string, description: string|null, version: number, defaultConfig: WidgetConfigData }`
- **`WidgetSummaryData`** `{ id: string, name: string, templateSlug: TemplateSlug|null, templateName: string|null, riotAccount: RiotAccountSummaryData, queue: Queue, isActive: boolean, publicUrl: string, lastViewedAt: string|null, updatedAt: string }`
- **`WidgetDetailData`** `{ id: string, name: string, templateSlug: TemplateSlug|null, riotAccountId: number, queue: Queue, config: WidgetConfigData, isActive: boolean, publicUrl: string, createdAt: string, updatedAt: string }`
- **`WidgetOptionsData`** `{ queues: Queue[], fields: WidgetField[], fonts: FontFamily[], sizes: WidgetSize[], aligns: TextAlign[], locales: Locale[] }`
- **`WidgetFormPageData`** `{ widget: WidgetDetailData|null, templates: TemplateSummaryData[], riotAccounts: RiotAccountSummaryData[], options: WidgetOptionsData, limits: LimitsData }`
- **`DashboardPageData`** `{ widgets: WidgetSummaryData[], riotAccounts: RiotAccountSummaryData[], limits: LimitsData }`
- **`WidgetUpsertData`** (request)
  - `name`: string 1..60.
  - `riotAccountId`: number, debe pertenecer al usuario (error en `riotAccountId`).
  - `templateSlug`: `TemplateSlug`.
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

`WidgetStatus`: `ok` (caché fresca) · `stale` (caché vencida, sync encolado) · `pending` (sin datos aún) · `unavailable` (Riot falló y no hay caché) · `disabled` (`is_active = false`).

### 006 — Landing

- **`LandingPageData`** `{ platforms: PlatformOptionData[], defaultPlatform: Platform, templates: TemplateSummaryData[], sampleVariables: WidgetVariablesData }`
- **`TryPreviewRequestData`** (JSON body) `{ gameName, tagLine, platform, queue: Queue, templateSlug: TemplateSlug }` — mismas reglas que `LinkRiotAccountData`.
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
| `TemplateSlug` | `compact-line`, `card`, `badge-only`, `vertical` |
| `WidgetField` | `icon`, `riot_id`, `level`, `emblem`, `rank`, `lp`, `wins_losses`, `winrate`, `streak`, `queue_label` |
| `FontFamily` | `inter`, `montserrat`, `poppins`, `roboto_mono`, `bebas_neue` |
| `WidgetSize` | `sm`, `md`, `lg`, `xl` |
| `TextAlign` | `left`, `center`, `right` |
| `WidgetStatus` | `ok`, `stale`, `pending`, `unavailable`, `disabled` |
| `ErrorCode` | ver abajo |

### `ErrorCode`

| Código | HTTP (JSON) | Significado |
|---|---|---|
| `VALIDATION_FAILED` | 422 | Uso interno; en JSON se usa el 422 estándar |
| `UNAUTHENTICATED` | 401 | Endpoint JSON sin sesión |
| `RATE_LIMITED` | 429 | Rate limit propio |
| `WIDGET_NOT_FOUND` | 404 | Token inválido/regenerado |
| `RIOT_ACCOUNT_NOT_FOUND` | 404 | Riot ID inexistente o sin invocador en la plataforma |
| `RIOT_ACCOUNT_ALREADY_LINKED` | — | Bag de validación |
| `RIOT_ACCOUNT_LIMIT_REACHED` | — | Bag de validación |
| `WIDGET_LIMIT_REACHED` | — | Bag de validación |
| `RIOT_RATE_LIMITED` | 503 | Nuestro cupo con Riot agotado |
| `RIOT_UNAVAILABLE` | 503 | Riot 5xx/timeout |
| `VERIFICATION_NOT_STARTED` | — | Bag |
| `VERIFICATION_EXPIRED` | — | Bag |
| `VERIFICATION_ICON_MISMATCH` | — | Bag |
| `VERIFICATION_TAKEN` | — | Bag: otro usuario ya verificó esa cuenta |

## Rate limits

Definidos con `RateLimiter::for()` en `AppServiceProvider`. Respuesta 429: Inertia → flash error + `back()`; JSON → `ErrorData{code: RATE_LIMITED, retryAfter}`.

| Limiter | Aplica a | Límite |
|---|---|---|
| `render` | `render.show`, `render.data` | 30/min por IP+token |
| `try-preview` | `try.preview` | 5/min y 30/día por IP |
| `riot-link` | `riot-accounts.store`, `verification.*` | 10/min por usuario |
| `riot-sync` | `riot-accounts.sync` | 1/min por cuenta Riot |
| `variables` | `riot-accounts.variables` | 30/min por usuario |
| `web` | resto autenticado | 120/min por usuario |
| `oauth` | `auth.google.*` | 20/min por IP |

## Stubs (`APP_STUBS=true`)

`routes/stubs.php` registra las **mismas URIs y nombres** que las rutas reales para las páginas Inertia y endpoints JSON, devolviendo fixtures de `app/Data/Fixtures/`. Las acciones (POST/PUT/DELETE) en modo stub redirigen con flash de éxito sin persistir. Login en modo stub: `GET /auth/google/redirect` autentica directamente al usuario fixture. Nunca se cargan si `APP_ENV=production`.

Fixtures disponibles:

| Clase | Métodos |
|---|---|
| `SharedFixtures` | `authUser()`, `shared(?bool $guest)`, `platforms()`, `limits()` |
| `RiotAccountFixtures` | `verified()`, `unverified()`, `pendingVerification()`, `all()`, `summaries()`, `summary()`, `page()`, `emptyPage()` |
| `VariablesFixtures` | `ranked()`, `master()`, `unranked()`, `losingStreak()` |
| `TemplateFixtures` | `all()`, `get(TemplateSlug)`, `defaultConfig(TemplateSlug)` — **referencia del seeder** |
| `WidgetFixtures` | `detail()`, `summaries()`, `options()`, `createPage()`, `editPage()`, `dashboard()`, `emptyDashboard()`, `render(WidgetStatus)` |
| `LandingFixtures` | `page()`, `tryPreview()` |
| `ProfileFixtures` | `page()` |
