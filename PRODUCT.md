# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Race committees (comité de course)** — CVVFCM first, and any French FFVoile club: print the A4 weather bulletin before a regatta and pin it to the club notice board. The founding job.
- **Individual sailors** — check wind for their own spot on a phone; star favorites, create custom spots (a mooring, a sailing area).
- **General public via SEO** — anyone in France landing on a commune's forecast page from search (~9k imported city spots exist to catch them).

## Product Purpose

Generate a **highly readable, printable weather summary** for a French location: today + tomorrow at race-relevant hours (daily bulletin), or today hour-by-hour 06:00–20:00 (hourly bulletin). Success = a committee member glances at the printed page and knows whether racing is on. Deliberately simple: no map, no complex features.

## Positioning

**Print-first bulletin.** The A4 page pinned to the club notice board *is* the product — designed for paper first, screen second (landscape daily, portrait hourly). Météo-France, Windy, and consumer weather apps cannot truthfully claim that.

## Operating Context

- Ritual: committee prints the bulletin the morning of a race; sailors and members read it on the board.
- Wind is the decision driver: knots, gusts, direction arrows, per-slot wind bars.
- Data: Open-Meteo (Météo-France seamless model), fetched synchronously on request, fresh ≤ 1 h, cached (Postgres + Souin, Cloudflare in front).
- Spots: FFVoile clubs + French communes (≥1000 pop.) imported; visitors add private custom spots; arbitrary 2-decimal coordinates also work.
- Exposed as an MCP tool (`weather_forecast`, `weather_forecast_hourly`) besides the web pages.

## Capabilities and Constraints

Durable constraints (confirmed, future work must respect):

- **Near-zero hosting cost** — free tiers (small OKE nodes, which also run Postgres) are permanent, not a phase. Features must stay cheap: aggressive caching, no always-on workers, a small database volume.
- **Printed bulletin content stays French-only** regardless of UI locale (race committees are French). UI chrome is fr+en.
- **No user accounts, ever** — localStorage visitor UUID is a product stance (privacy, zero friction), not a shortcut. Favorites/custom spots key on it.
- **Print output is frozen** — the A4 layouts are validated with real users; print snapshots must pass unregenerated. Changes need explicit sign-off.

Technical facts: Symfony 8.2 / FrankenPHP (worker mode), AssetMapper + importmap (no Node build), Turbo Drive, AMP variants of forecast pages (75 KB style cap, no inline styles/JS), pages byte-identical for every visitor (shared caches) — personalization is client-side only. Forecast pages 503 with a themed error page when the weather source is unreachable.

## Brand Commitments

- Name **Meteoprint**, hosted at meteoprint.cvvfcm.fr; sail-and-sheet mark (header, favicon, manifest icons).
- **« Le Plan d'eau » design system** (screen only, documented in DESIGN.md): the club lake as a flat faceted landscape (sky, hills, water), one panel per job on the homepage, weather figures on plain ground, Archivo variable, wind as meteorological barbs. Standing user bans: **no gauges/meters, no uppercase text-transform, no ruled-line grammar, no colored fields behind weather data**.
- **A CVVFCM product, not the CVVFCM site**: colors and shapes come from the club's brochure, but the club's name appears only in the footer line, and its logo is not used.
- Voice: plain, nautical when it fits (« Avis de grain » error page); playful but directive. French marine notation for wind (compass points O/SO/NO).

## Evidence on Hand

- Real data pipelines: FFVoile club import (`src/Bridge/Ffvoile/`), geo.gouv communes import (`src/Bridge/GeoGouv/`), Open-Meteo bridge (`src/Bridge/OpenMeteo/`).
- Validated print layouts under e2e snapshot guard (`tests/e2e/`, printable + print-orientation specs).
- No testimonials, case studies, or usage metrics on hand — do not fabricate any.

## Product Principles

1. **Paper is the primary screen.** Every forecast feature must earn its place on (or deliberately stay off) the printed page.
2. **One glance decides.** Readability of wind data beats completeness; no map, no feature creep.
3. **Cheap by construction.** If a feature needs an always-on process or defeats the cache, redesign it.
4. **Zero friction, zero identity.** No signup, no cookie walls; a URL is enough.
5. **Same bytes for everyone.** Shared caches serve every visitor identical HTML; personalization happens client-side.

## Accessibility & Inclusion

A11y is a maintained concern (dedicated fix pass done): semantic landmarks, skip link, `aria-pressed` favorites, `prefers-reduced-motion` guards on all animation, print output readable as plain monochrome line art. No formal WCAG target committed.
