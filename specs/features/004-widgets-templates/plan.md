# 004 — Plan técnico

## Migraciones
- `create_templates_table`, `create_widgets_table` según data-model (`widgets.id` uuid con `HasUuids`).
- `TemplateSeeder`: crea/actualiza los 4 templates usando `TemplateFixtures::get()` como fuente (un test verifica la igualdad).

## Backend
- Modelos `Template`, `Widget` (casts: `config` → `WidgetConfigData::class` vía cast de laravel-data, `queue` → `Queue`), `WidgetPolicy`.
- `App\Support\Widgets\PublicToken::generate()` → `Str::random(32)` con reintento ante colisión.
- `App\Http\Controllers\DashboardController` → `DashboardPageData`.
- `App\Http\Controllers\WidgetController` — `create`, `store`, `edit`, `update`, `destroy`.
- `App\Http\Presenters\WidgetPresenter` → `WidgetSummaryData` / `WidgetDetailData` (incluye `publicUrl` con `route('render.show', token)` en el dominio render).
- Validación extra en controller: límite de widgets; el jugador se resuelve con `ResolvePlayer` (003) y sus excepciones se traducen a errores `gameName` / `platform` / `riot` (D-09).

## Frontend
```
resources/js/render/templates/          # compartido con el entry render (Preact-compatible, D-05)
  index.ts                              # registry slug → componente
  CompactLine.tsx  Card.tsx  BadgeOnly.tsx  Vertical.tsx
  parts/ Emblem.tsx RankLabel.tsx WinLoss.tsx Winrate.tsx Streak.tsx ProfileIcon.tsx
  styles.ts                             # config → CSS variables (--w-text, --w-accent, --w-scale, --w-font...)
  labels.ts                             # textos mínimos es/en del widget
resources/js/Pages/Dashboard/Index.tsx
resources/js/Pages/Widgets/Create.tsx, Edit.tsx  → ambos usan Components/widgets/WidgetEditor.tsx
resources/js/Components/widgets/
  WidgetEditor.tsx        # layout 2 columnas: controles | preview (apilado en móvil)
  TemplatePicker.tsx
  FieldsChecklist.tsx     # reorder accesible
  ColorInput.tsx  FontSelect.tsx  SizeSelect.tsx  AlignToggle.tsx
  WidgetPreview.tsx       # damero, toggle fondo, usa registry
  ObsUrlPanel.tsx         # copiar + instrucciones
  WidgetCard.tsx          # dashboard
  CopyButton.tsx
resources/js/lib/contrast.ts            # ratio WCAG (+ Vitest)
```
- Formularios con `useForm<WidgetUpsertData>()` de Inertia; buscador `PlayerSearch` + preview con `usePlayerLookup` (003); `lib/riotId.ts` (`parseRiotId`, movido desde 002).
- Los templates no importan nada de Inertia ni de librerías UI (requisito del entry render).
- Fuentes woff2 en `public/fonts/` (D-12) declaradas en `resources/css/widget-fonts.css`, importada por ambos entries.

## Tests
- Pest: CRUD completo, policy 404, límite 20, validación anidada de config (errores `config.*`), resolución del jugador (ok, 404 → `gameName`, sin invocador → `platform`, 503 → `riot`), dos widgets con el mismo jugador comparten fila en `players`, token de 32 chars único, seeder = fixtures, contrato de props de las 3 páginas.
- Vitest: cada template con fixtures ranked/master/unranked/losingStreak (snapshot DOM), `styles.ts`, `contrast.ts`, `FieldsChecklist` (teclado).
- Playwright (stub): crear widget → cambiar color → ver preview actualizada → guardar → copiar URL.
