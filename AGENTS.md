# CLAUDE.md

Guidance for working in this repository.

## What this is

**meteoprint** — a Symfony 8.2 app for generating printable weather reports.

### Scope

A simple weather website — **no map, no complex features**. Core goal: generate
a **highly readable, printable summary** of today's and tomorrow's weather.

- **Data source**: [Open-Meteo](https://open-meteo.com/) (via `symfony/http-client`).
- **On-demand generation**: a missing or stale forecast is fetched **synchronously
  while rendering** (short HTTP timeout), persisted in Postgres (fresh ≤ 1 h), and the
  complete page is served with a public TTL so Souin caches it. No queue, no worker:
  the previous async Messenger + Mercure pipeline kept the (then serverless) database
  awake around the clock.
- **Frontend**: AssetMapper + importmap only (no Node/bundler). Keep it light;
  the print stylesheet is a first-class concern.

## Architecture — Light DDD

Bridge pattern for third-party integrations. Each external service lives under `src/Bridge/`:

- **`src/Bridge/Ffvoile/`** — French Sailing Federation integration
- **`src/Bridge/GeoGouv/`** — French communes import (geo.api.gouv.fr)
- **`src/Bridge/OpenMeteo/`** — Weather data integration

**Layer separation:**
- **Bridge** — external service adapters (SDK, provider-specific types)
- **Entity** — domain model (core business entities)
- **Message/MessageHandler** — application layer (CQRS commands, invoked synchronously)
- **Controller** — presentation layer (HTTP handlers)
- **Command** — CLI entry points (orchestration, stays in Bridge subnamespace)

**ValueObjects:**
- Provider-specific VOs live in their Bridge (`FFVClubId` → `Bridge/Ffvoile/`)
- Shared VOs stay in `src/ValueObject/` (`Geo`, `ForecastSlot`)

## Stack

- **PHP 8.5+**, Symfony 8.2.*
- **Doctrine ORM 3** + migrations + fixtures (dev/test), **PostgreSQL 19**
- **FrankenPHP** (Caddy) as the runtime — see `Dockerfile`, `.infra/docker/php/Caddyfile`
- **AssetMapper** + importmap for frontend (`assets/`, `importmap.php`); no Node build
- Translations via `symfony/translation`

## Running (Docker, via Makefile)

**Use Makefile, not direct `docker compose` commands** (except `docker compose logs`).

```bash
make run          # First run: TLS + pull + build + up + DB reset + assets. Then just starts containers
make up           # Start containers only
make reset        # Reset/create the database
make cli          # Bash shell in the php container
make test         # Run PHPUnit tests
make reset-test   # Reset test DB + run tests
make cs           # Fix code style (php-cs-fixer + twig-cs-fixer)
make clean        # Stop containers, remove all data/volumes/vendor
```

Run `bin/console` and `composer` **inside the php container** (`make cli`, or
`docker compose exec php ...`). The entrypoint waits for the DB and auto-runs
pending migrations on container start.

App served at `https://localhost` (ports 80/443 configurable via `HTTP_PORT`/`HTTPS_PORT`).

## Layout

- `src/` — app code, PSR-4 `App\` (Controller, Entity, Repository, DataFixtures)
- `config/packages/` — per-bundle config
- `migrations/` — Doctrine migrations
- `templates/` — Twig
- `assets/` — JS/CSS served via AssetMapper
- `.infra/docker/` — Caddyfile, entrypoint, TLS certs
- `.infra/helm/meteoprint/` — prod chart (web + migrate hook + CNPG database + forecast
  purge). See "Production database".

## Production database

CloudNativePG, declared by the chart (`templates/database-cluster.yaml`, Cluster
`meteoprint-db`). The operator is installed cluster-wide and is not part of this chart.

- **No database credential goes through CD.** The operator generates the owner's password
  into the Secret `meteoprint-db-app`; the pods build `DATABASE_URL` from its `uri` key
  (`meteoprint.database.env` in `_helpers.tpl`). Kubernetes expands `$(VAR)` only from
  variables declared *earlier* in the same `env` list: that order is load-bearing.
- **`helm.sh/resource-policy: keep`**: uninstalling or rolling back leaves the data.
  Deleting it is a deliberate `kubectl delete cluster meteoprint-db`.
- **Locale is builtin `C.UTF-8`**, not CNPG's default `C`, where `lower('É')` stays `É` and
  `SpotRepository::search()` misses accented names. It is fixed at database creation.
- **Past forecasts are purged daily** (`templates/forecast-purge-cronjob.yaml`). The app
  never deletes `forecast` / `hourly_forecast` rows; without the purge they fill the volume.
- **No backup, one instance, one disk** (`longhorn-cnpg`): losing the node's disk loses
  favorites and custom spots. To rebuild the rest, run `app:ffvoile:fetch-clubs` **then**
  `app:cities:import` — the club import only checks slugs against other clubs. The city
  import allows PHP 512M, the web pod's whole memory limit: run it in its own Job.

## Conventions

- `services.yaml` uses autowire + autoconfigure; classes in `src/` are auto-registered.
- `APP_ENV=dev` locally; container image builds `prod`.
- Doctrine ORM 3 / DBAL: use attributes for entity mapping (no annotations).
- **Exceptions**: every custom exception extends a native PHP exception
  (`\RuntimeException`, `\InvalidArgumentException`, …) **and** implements
  `App\Exception\ExceptionInterface`, so callers can catch any project error via
  that interface.
- **Third-party integrations** live under the `App\Bridge\` namespace
  (e.g. the Open-Meteo SDK at `App\Bridge\OpenMeteo\`).
- **Code quality & typing** — use every quality keyword the language offers:
  - `declare(strict_types=1);` in **every** PHP file.
  - Classes are **`final` by default**. Exceptions: Doctrine entities (lazy-loading
    proxies — non-final unless using PHP 8.4 native lazy objects), interfaces, and
    deliberate extension points.
  - **`readonly`** on every constructor-promoted property and any property assigned
    once. When **all** of a class's state is read-only, declare the whole class
    `final readonly` (and drop the now-redundant per-property `readonly`) — this
    covers value objects, DTOs, and stateless services/controllers. Not possible
    when extending a non-readonly parent (Symfony form types, native exceptions): keep
    per-property `readonly` there.
  - **Full type coverage**: every parameter, return, and property is typed natively;
    fall back to `mixed` only when unavoidable.
  - Document **array shapes** with PHPDoc generics (`list<T>`, `array<K, V>`,
    `array{...}`) wherever a bare `array` appears — PHPStan heavy requires it.
  - Typehint the **narrowest interface** (`UrlGeneratorInterface`, `FormFactoryInterface`, …).
  - Native **backed enums** for closed sets.
  - **Typed class constants** (PHP 8.3+): `private const int MAX = 8;`, `public const self DEFAULT = self::X;`.
- **Route names** are bare and meaningful (`homepage`, `forecast`, `geocode_search`) —
  do NOT prefix with `app_` (it carries no information).
- **HTTP verbs** use `Request::METHOD_*` constants, never string literals
  (`methods: [Request::METHOD_GET]`, `'method' => Request::METHOD_POST`). Exception:
  the `App\Bridge\` SDKs stay decoupled from HttpFoundation and pass the verb as a
  string to the HTTP client.
- **Controllers** do NOT extend `AbstractController`. They are invokable (ADR),
  `final`, and receive collaborators via constructor injection (`FormFactoryInterface`,
  Twig `Environment`, `UrlGeneratorInterface`, …), returning `Response` /
  `JsonResponse` / `RedirectResponse` directly. `src/Controller/` is registered with
  the `controller.service_arguments` tag in `services.yaml`. (Set the 422 status on an
  invalid submitted form by hand — there is no base class to do it.)

## Testing — MANDATORY

**Every new PHP feature ships with PHPUnit coverage.** A feature without tests is
not finished — same rule as the linters.

- **Unit/integration**: `KernelTestCase` for services (real repository + DB,
  `MockHttpClient` for outbound HTTP, `MockClock` for time) — see
  `tests/Bridge/OpenMeteo/MessageHandler/FetchForecastHandlerTest.php`,
  `tests/State/WeatherForecastProcessorTest.php`.
- **Functional**: `WebTestCase` through the real HTTP entry point (controllers,
  `/mcp` JSON-RPC) — see `tests/Controller/`.
- Cover at minimum: the happy path, the branch variants that change behavior
  (cache hit vs miss, fresh vs stale), and input validation/error handling.
- Run `make reset-test` once (creates the test DB), then `make test`.

## Linters — MANDATORY

All produced code MUST pass every linter the CI runs (`.github/workflows/ci.yaml`).
A change that fails any linter is not finished. Run via Makefile after every change
and fix violations — never leave or baseline failures in project code.
Authoritative list lives in `ci.yaml`; currently:

- **PHPStan** (heavy: level max + bleedingEdge): `make stan`
- **PHP CS Fixer**: `make cs`
- **Twig CS Fixer**: `make cs`
- **PHPUnit**: `make test` (`make reset-test` before. Once is enough)
- Container/YAML/Twig/Translations: `make cli` then `bin/console lint:*`
- **ESLint** (`npx eslint assets`), **StyleLint** (`npx stylelint assets/**/*.css`),
  **hadolint** on the `Dockerfile`

## Forecast pipelines (daily + hourly)

Two parallel, deliberately decoupled pipelines share the same shape. When touching one,
mirror the other:

| Concern | Daily (5 slots, today+tomorrow) | Hourly (06:00–20:00, today only) |
|---|---|---|
| Entity / repo | `Forecast` / `ForecastRepository` | `HourlyForecast` / `HourlyForecastRepository` |
| Message / handler | `FetchForecast` / `FetchForecastHandler` | `FetchHourlyForecast` / `FetchHourlyForecastHandler` |
| Renderer | `ForecastPageRenderer` | `HourlyForecastPageRenderer` |
| Section anchor id | `forecast-day-<Ymd UTC>` | `forecast-hours-<Ymd UTC>` |
| Routes | `forecast`, `forecast_spot`, `forecast_spot_amp` | `forecast_hours`, `forecast_spot_hours`, `forecast_spot_hours_amp` |
| MCP tool | `weather_forecast` (`WeatherForecastProcessor`) | `weather_forecast_hourly` (`WeatherForecastHourlyProcessor`) |

Shared invariants (both pipelines):

- **2-decimal grid** everywhere (`PRECISION = 2`): rounded position is the DB unique key
  `(position, day)` and the route requirement (`\.\d{1,2}`) — keep them in sync or
  links 404.
- **Freshness**: `STALE_AFTER = 'PT1H'` on the entity; missing/stale → the renderer
  invokes the fetch handler **synchronously** (OpenMeteo client capped at 5 s
  timeout/max_duration, 1 retry), re-reads the row, and serves the complete page with
  `public` + `max-age`/`s-maxage` until `staleAt()` (Souin caches it). If the fetch
  fails (or OpenMeteo returns no hourly block), render whatever exists — stale row or
  `.day__loading` placeholder — with NO cache headers so the next visitor retries.
- MCP processors and web renderers share the same handlers and DB cache.

## « Le Plan d'eau » design system (screen only)

Full visual reference: `DESIGN.md`. Mechanics that bite:

- **All screen styling lives in `@media screen { }` blocks** in `assets/styles/app.css` /
  `forecast-hours.css`. The legacy `:root` values (app.css lines 1–8) and every
  pre-redesign base rule are frozen: print inherits them for properties the
  `@media print` block doesn't override, so editing them changes paper output. New
  screen elements join the unscoped `display: none` list at the top of the theme section
  and are enabled under `@media screen` (`.site-header`, `.lake`, `.home__sheet`,
  `.forecast__print`, …).
- Tokens: legacy names (`--ink/--muted/--line/--bg/--accent`) are *remapped* under
  `@media screen`; lake tokens cover ground (`--sky/--surface/--zebra`), scenery
  (`--facet-*/--hill*/--water*`) and panels, always used in pairs (`--meadow` with
  `--on-meadow`, `--deep` with `--on-deep`, `--shallow` with `--on-shallow`). User bans in
  force: **no gauges/meters, no `text-transform: uppercase`, no ruled-line grammar, no
  colored fields behind weather data** (rows separate by zebra tint).
- **Slanted buttons paint their cut on `::before`**: `clip-path` on the control itself
  would clip its focus ring.
- **Header, footer and scenery are partials** shared by canonical and AMP layouts
  (`templates/partials/_site_header.html.twig`, `_site_footer.html.twig`,
  `_lake_head.svg.twig`, `_mark.svg.twig`). The logo inside `.forecast__print-footer` is
  the previous one on purpose: it is printed, so it is frozen.
- **`.site-header` is absolutely positioned and transparent**: every page's first block must
  be sky-colored and add `--header-height` to its top padding.
- **The homepage makes no database query**: department shortcuts and the CVVFCM hourly
  example are static links, the boats are decorative, and `assets/images/bulletin-*.webp`
  are dated captures of the real printed pages.
- **Theme**: light on `:root` in `@media screen`; the dark set is declared TWICE and
  must stay in sync — `prefers-color-scheme: dark` guarded by
  `:root:not([data-theme="light"])`, and `:root[data-theme="dark"]`. A pre-paint inline
  script in `base.html.twig` stamps `<html data-theme>` from
  `localStorage['meteoprint.theme']`; `theme_controller.js` cycles auto→light→dark in
  the header. AMP pages have no JS → auto only. Print never matches (`screen`).
- **Fonts**: Archivo variable woff2 in `assets/fonts/`, declared in
  `templates/partials/_font_face.html.twig` (NOT in app.css — AssetMapper's CSS url()
  compiler rewrites to relative digested paths that 404 when `amp_inline_styles()`
  inlines the CSS on `/forecast/...` URLs; the Twig partial uses `asset()` absolute URLs
  and is included in both bases + `hours.amp.html.twig`'s `amp_custom_styles` block).
- **Weather icons**: inline SVGs per code in `templates/weather/icons/<name>.svg.twig`,
  name from `WeatherCode::iconName()` / `weather_icon_name` filter. Full inline SVG (no
  sprite/`<use>`: shadow-DOM blocks per-part CSS colors; inline `style` is banned by AMP
  and by the `[style]`-count test). Duotone `.wi-part--*` colors are screen-scoped
  (sun/moon gold, rain/snow blue, bolt red); icons print as currentColor line art
  inside masked rows (`.wi` 1em box pins print geometry).
- **Wind barbs** (`templates/weather/_wind_barb.svg.twig`, counts from
  `windSpeed|wind_barbs` / `App\Weather\Wind::barbs()`): pennant 50 kn, full feather
  10, half 5, calm = circle — professional notation, never a gauge. Compass points via
  `|cardinal` are **French marine** (O/SO/NO, not W/SW/NW). The wind-direction `↓`
  glyph prints (frozen text node); on screen it is hidden and `.slot__arrow-mark`
  carries the barb, rotated by inline style (canonical) or `--dir-N` buckets (AMP).
- AMP `<style amp-custom>` is ~67 KB of the 75 KB cap on the hourly page (guarded by
  `HourlyForecastControllerTest`): add rules sparingly; AMP forbids `!important`
  (two pre-existing ones live in the print block) and range media-query syntax.
- After visual changes: regenerate the 6 mobile e2e snapshots; the 6 print snapshots
  must pass WITHOUT regeneration. **Souin caches page HTML ≤1 h** — after template/CSS
  changes, restart the php container (clears the in-memory cache) or you'll screenshot
  and print-test stale markup.
- TomSelect's vendor sheet loads *after* app.css: overriding `.ts-control`/`.ts-dropdown`
  needs ≥ (0,4,0) specificity (e.g. `.home__field .ts-wrapper.single .ts-control`), never
  `!important` (AMP). Don't put `overflow: hidden` on `.home__hero` — it clips the
  autocomplete dropdown.

## Spots: clubs & cities

- `Spot` covers both FFVoile clubs (`SpotType::FFV_CLUB`, identity `ffvClubId`) and French
  cities (`SpotType::CITY`, identity `insee_code`). Imports are manual, idempotent console
  commands: `app:ffvoile:fetch-clubs` and `app:cities:import` (geo.api.gouv.fr, population
  floor `--min-population` default 1000, `--dept` to restrict). City slugs are deterministic
  `name-postcode` (`sainte-colombe-69580`, SlugGenerator suffixes on residual collision);
  slug uniqueness is global across types.
- Department pages list clubs and cities in separate type-filtered sections; the geocode
  autocomplete serves three optgroups (clubs / cities / geocoded places).
- **BE/LU cities are not supported yet**: geo.api.gouv.fr is France-only,
  `Spot::normalizePostcode()` rejects 4-digit postcodes, and the department model is
  French. A future import needs its own bridge + a country-scoped identity.
- Corsica limitation (pre-existing): department is derived from the postcode prefix, so
  `20xxx` groups under "20", never `2A`/`2B`.

## Favorites & custom spots (anonymous, no accounts)

- Identity = browser-generated UUID in localStorage (`assets/visitor.js`, key
  `meteoprint.visitor`); favorites persist server-side in the `favorite` table keyed by
  it (unique `(visitor_id, spot_id)`, FK cascade). Custom spots are `SpotType::CUSTOM`
  `Spot` rows owning a `created_by` uuid — private: excluded from sitemap/search
  (repository-level `type != CUSTOM`), postcode NULL keeps them off department pages,
  forecast pages render `noindex`.
- **Never server-render per-visitor markup**: forecast pages are Souin shared-cached.
  The star button is byte-identical for everyone
  (`aria-pressed="false"`); state hydrates in Stimulus `connect()` from the localStorage
  mirror (`meteoprint.favorites`), then reconciles against `GET /api/favorites`.
- JSON API (`/api/favorites` GET/POST, `/api/favorites/{slug}` DELETE,
  `/api/spots/{slug}` DELETE) sends `Cache-Control: no-store, private` and has **no
  CSRF by design**: no ambient credential exists (no cookie-based auth); POST requires
  `Content-Type: application/json` to block form posts. Note: `symfony/security-csrf`
  is NOT installed — the csrf.yaml config is inert and forms render no `_token`.
- JS list rendering must stay `createElement`/`textContent` only — custom spot names are
  user-controlled (XSS).
- The `/spots/nouveau` form reuses the `.home__field` wrapper for TomSelect dark-mode
  overrides; `.home__field label` is sr-only, so `.spot-new__field label` un-hides it —
  keep both rules in sync.

## PWA: installable, no offline mode

The manifest makes the site installable; browsers need no service worker for that.
Offline is deliberately unsupported: a saved forecast would look current. `public/sw.js`
only removes the worker that older visits installed. Don't delete the file, and don't
register a worker again.

## Print CSS gotchas

- Global sheet `assets/styles/app.css` sets `@page { size: a4 landscape }`. The hourly page
  is A4 **portrait**: `assets/styles/forecast-hours.css` (which re-declares `@page`) is
  loaded **only** by `templates/forecast/hours.html.twig`, injected *after* the importmap
  output by overriding `{% block javascripts %}` with `{{ parent() }}` + `<link>` —
  putting it in `{% block stylesheets %}` silently loses the `@page` cascade (that block
  renders *before* `app.css`).
- **Page-scoped stylesheets MUST carry `data-turbo-track="dynamic"`**: Turbo Drive merges
  `<head>` across visits, so an untracked page-specific `<link>` stays loaded on every page
  navigated to afterwards — this leaked the hourly portrait `@page` onto the two-day
  bulletin. Guarded by `tests/e2e/print-orientation.spec.ts` (Chromium `page.pdf()`
  MediaBox checks, incl. after Turbo navigation) and link-presence assertions in the
  forecast controller tests.
- AMP inlines all CSS in the single `<style amp-custom>`: `amp_inline_styles(...paths)`
  (variadic, `src/Twig/AmpExtension.php`) concatenates `app.css` + extras; override
  `{% block amp_custom_styles %}` (in `templates/amp/base.html.twig`) to add a sheet.
  AMP forbids inline `style` attributes (wind arrows use the 16 `slot__arrow--dir-N`
  bucket classes) and the range media-query syntax (`(width <= 40rem)` — use `max-width`).

## e2e (Playwright)

- Specs in `tests/e2e/`, snapshots committed per browser. Regenerate after an intentional
  visual change: `BASE_URL=https://localhost npx playwright test <spec> --update-snapshots`.
- `BASE_URL` overrides the target origin (default `https://localhost`) when another local
  project holds ports 80/443 (`HTTP_PORT=8080 HTTPS_PORT=8443 make up`).
- Hide `uzu-consent` and `.sf-toolbar` **before** measuring layout in specs: the dev
  toolbar's AJAX-request table is wider than a phone viewport and flakily breaks
  horizontal-overflow assertions.

## Notes

- Tests live in `tests/` (PSR-4 `App\Tests\`), run with `bin/phpunit`.

<!-- BEGIN AI_MATE_INSTRUCTIONS -->
AI Mate: project diagnostic tools, exposed through the `docker compose exec -T php vendor/bin/mate` CLI.

- Provenance: this block is generated by `docker compose exec -T php vendor/bin/mate discover`. The tooling is a regular dev dependency of this project, verifiable in `composer.json` (`symfony/ai-mate`); the binary lives at `vendor/bin/mate`.
- Invocation: always run Mate as `docker compose exec -T php vendor/bin/mate`; another interpreter reports on a runtime that is not this application's, and Mate refuses to start under one.
- The tools report measured facts about the running application; prefer them over inferring the same information from reading code. They are described in `mate/AGENT_INSTRUCTIONS.md`.
- Discover the tool surface with `docker compose exec -T php vendor/bin/mate tools:list`, inspect parameters with `tools:inspect <tool>`, and run a tool with `tools:call <tool> --<param>=<value>` (add `--format=json` for machine-readable output).
- Installed extensions: symfony/ai-mate.
<!-- END AI_MATE_INSTRUCTIONS -->
