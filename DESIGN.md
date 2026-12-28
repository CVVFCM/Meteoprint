---
name: Meteoprint
description: Print-first regatta weather bulletins wearing a racing-dinghy livery on screen.
colors:
  regatta-blue: "#0b5fce"
  regatta-blue-deep: "#0a4aa6"
  spinnaker-coral: "#f4502e"
  coral-band: "#c93f1c"
  lime-signal: "#5cb800"
  sun-gold: "#f5b40a"
  ink: "#12203a"
  muted: "#55647e"
  line: "#dbe4f0"
  sail-white: "#f7f9fc"
  paper: "#eef3fa"
  surface: "#ffffff"
  night-navy: "#0a1428"
typography:
  display:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(2.2rem, 5.5vw, 3.2rem)"
    fontWeight: 800
    lineHeight: 1.1
    letterSpacing: "-0.02em"
  headline:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 800
    letterSpacing: "-0.02em"
  title:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "1.2rem"
    fontWeight: 800
    letterSpacing: "-0.01em"
  body:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.4
  label:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "0.85rem"
    fontWeight: 600
rounded:
  s: "6px"
  m: "10px"
  l: "16px"
  pill: "999px"
components:
  button-primary:
    backgroundColor: "{colors.regatta-blue}"
    textColor: "{colors.sail-white}"
    rounded: "{rounded.pill}"
    padding: "0.7rem 1.4rem"
  button-primary-hover:
    backgroundColor: "{colors.regatta-blue-deep}"
  pill-link:
    backgroundColor: "color-mix(in srgb, #0b5fce 12%, transparent)"
    textColor: "{colors.regatta-blue-deep}"
    rounded: "{rounded.pill}"
    padding: "0.4rem 0.9rem"
  pill-link-hover:
    backgroundColor: "color-mix(in srgb, #0b5fce 22%, transparent)"
  band-today:
    backgroundColor: "{colors.coral-band}"
    textColor: "{colors.sail-white}"
    padding: "0.8rem 1.5rem"
  band-tomorrow:
    backgroundColor: "{colors.regatta-blue}"
    textColor: "{colors.sail-white}"
    padding: "0.8rem 1.5rem"
---

# Design System: Meteoprint — « La Livrée »

<!-- Recorded from the built code after the La Livrée finish review (disposition: ship).
     Direction contract: HTML comment, first child of <body>, templates/base.html.twig
     (seed 22b684f7 r1). This file replaces the rejected « L'Almanach » system. -->

## Overview

**Creative North Star: "La Livrée" — the racing-dinghy livery.**

The forecast wears a race livery. Saturated color-blocked panels carry the page the way sponsor paint carries a hull: a solid regatta-blue chrome band as masthead, a deeper blue hero block beneath it, and forecast panels wearing colored header bands (today in spinnaker coral, tomorrow in regatta blue). Wind is professional meteorological barb notation plus bold numerals — never a gauge, never a meter. The system refuses both the ruled-paper heritage of the printed bulletin and the gradient mush of consumer weather apps.

Two worlds share the tokens. Light is the daytime regatta: sail-white ground (#f7f9fc), white panel hulls, four saturated role colors. Dark is the night race: deep navy water (#0a1428) with the livery colors staying lit (every role color has a brighter dark-theme value). The visitor's theme is auto by default (prefers-color-scheme); a header toggle can pin light or dark, stamped on `<html data-theme>` by a pre-paint inline script in `templates/base.html.twig` so a pinned theme never flashes.

Everything above is screen-only. The printed A4 bulletin (the actual product — pinned to a club notice board) is byte-frozen under e2e snapshot guard and keeps resolving a legacy monochrome token set. The livery exists strictly inside `@media screen`.

**Key Characteristics:**
- Color-blocked livery panels with colored header bands; band text is always the ground color.
- Wind as barb notation + numerals; knots in bold ink rival the temperature, gusts recede.
- Lowercase everywhere on screen — `text-transform: uppercase` is banned.
- Hull-curve radii with one asymmetric "bow" corner per panel; zebra rows instead of ruled lines.
- Soft modern depth: two shadow levels, tinted flat surfaces, no borders on livery panels.
- French marine voice: compass points are N/SO/O/NO (Ouest is O, not W); bulletin content is fr-only.

## Colors

Four saturated role colors on a near-white (or night-navy) ground; each color has one job and a lit dark-theme twin.

### Primary
- **Regatta Blue** (`--primary`, #0b5fce light / #4d94ff dark): the livery's hull color. Chrome band masthead, footer band, submit button, tomorrow's header band, wind barbs and arrows, section titles, and — at low opacity via `color-mix` — panel tints and zebra rows. Legacy `--accent` is remapped to the same value.
- **Regatta Blue Deep** (`--accent-strong`, #0a4aa6 light / #79b0ff dark): the hero block under the chrome band (deeper than the masthead so the seam reads), hover state of blue actions, and text color of tinted pill links.

### Secondary
- **Spinnaker Coral** (`--hot`, #f4502e / #ff7a58): today's energy and alerts. Favorites section heading, thunderstorm bolt fill, delete-pill tint.
- **Coral Band** (`--hot-band`, #c93f1c light / #ff7a58 dark): the band variant of the coral — deepened in light mode only so ground-colored band text clears 4.5:1. Used exclusively as the "today" header-band background on day and hours panels.

### Tertiary
- **Lime Signal** (`--lime`, #5cb800 / #86d93c): the signal flag. Focus-visible outlines everywhere (3px, offset 2px), the starred-favorite confirmation tint (18% mix), and the favorites "go" pill (22% mix with ink text — the hue carries, the text stays safe).
- **Sun Gold** (`--sun`, #f5b40a / #ffc94d): duotone fill of sun and moon icon parts, and the fill+stroke of a starred favorite's star.

### Neutral
- **Ink** (`--ink`, #12203a / #e9eefb): body text, bold knots figures, temperatures.
- **Muted** (`--muted`, #55647e / #9aabc7): secondary copy, gusts, weather labels, coords.
- **Line** (`--line`, #dbe4f0 / #24365c): the few remaining hairlines (dropdown borders); not a row divider.
- **Sail White** (`--bg`, #f7f9fc light) / **Night Navy** (#0a1428 dark): the page ground — and the text color on every colored band and blue button.
- **Paper** (`--paper`, #eef3fa / #101d38): dropdown headers, subtle secondary surfaces.
- **Surface** (`--surface`, #ffffff / #15264a): cards, the floating search form, panel base before tinting.

### Named Rules
**The Ground-on-Band Rule.** Text sitting on a colored band or blue button is `var(--bg)` — the page ground color — never plain white. This is what keeps ≥4.5:1 contrast in both themes (the coral band is pre-deepened in light mode for exactly this reason).

**The Tinted Hull Rule.** Livery panels are not white cards: their background is `color-mix(in srgb, var(--surface) 94%, var(--primary))`, and row rhythm comes from a 6%-primary zebra (`color-mix(in srgb, var(--primary) 6%, transparent)`, 10% on hover).

**The Two Declarations Rule.** The dark token set is declared twice in `assets/styles/app.css` — once for the auto path (`@media screen and (prefers-color-scheme: dark)` guarded by `:root:not([data-theme="light"])`) and once for the pinned path (`:root[data-theme="dark"]` under `@media screen`). Any dark token change must be made in both blocks, byte-identically.

## Typography

**Display & Body Font:** Archivo variable (self-hosted `fonts/archivo-latin-var.woff2`, wght 100–900, wdth 62–125%, `font-display: swap`, preloaded; the `@font-face` lives in `templates/partials/_font_face.html.twig` so `asset()` yields AMP-safe absolute URLs) with system-ui fallback.

**Character:** One grotesque doing everything through weight and width, not through case or family changes. Display sits at 800 with tight negative tracking; the brand wordmark stretches to `font-stretch: 105%`, headings compress to `96%`. Everything is lowercase-as-written.

### Hierarchy
- **Display / Hero** (800, `clamp(2.2rem, 5.5vw, 3.2rem)` via `--fs-hero`, -0.02em): homepage hero title, ground-colored on the deep-blue hero block.
- **Headline** (800, 2.25rem desktop / 1.6rem ≤40rem, -0.02em): page h1 — spot name, directory and legal titles. Solid ink; the frozen base's gradient-text is overridden away on screen.
- **Title / Band** (800, 1.2rem, -0.01em): panel header bands (day/hours titles); 1.25–1.35rem for section headings in regatta blue or coral.
- **Body** (400, 1rem–1.1rem, line-height 1.4): copy in ink, secondary copy in muted.
- **Figures** (700, tabular-nums): temperatures (1.35rem day panels / 1.05rem hours rows), knots (1.1rem / 1rem, ink), times, degrees, postcodes. Every number on the site is tabular.
- **Label** (600–700, 0.82–0.9rem): nav links, pill links, compass points (700, 0.85rem), form labels.

### Named Rules
**The Lowercase Rule.** No `text-transform: uppercase` anywhere on screen — a user-confirmed ban. Emphasis comes from weight (700/800), width, and color, never from case.

**The Tabular Figures Rule.** Any glanceable number — temperature, knots, gusts, degrees, hours, counts — sets `font-variant-numeric: tabular-nums` so columns of forecast rows align.

## Layout

Centered single-column shells: 60rem max for the daily forecast, 44rem for the hours page, 48rem for content/directories/legal, 34rem for forms. The daily bulletin is a two-panel CSS grid (`repeat(2, 1fr)`, 1.25rem gap) — today and tomorrow side by side, mirroring the printed A4 landscape.

Forecast rows are grids with fixed lead columns (daily slot: `5.5rem 7rem 1fr auto`; hourly: `3.5rem 1.75rem 1fr 3.5rem auto`). At ≤40rem everything reflows to a two-row grammar: time | temp on top, weather | wind below; the panel grid collapses to one column; the search form stacks.

Header bands bleed to panel edges with negative margins over the frozen base padding (day: `margin: -1.25rem -1.5rem 1rem`; hours: `-1rem -1.25rem 1rem`) — the base padding cannot change (print reads it), so the band reaches over it.

Media queries use legacy `max-width` notation on purpose: the stylesheet is inlined into AMP pages, whose parser rejects range syntax (`width <= 40rem`).

## Elevation & Depth

Soft modern depth, used sparingly: color blocking does most of the depth work (bands, tinted hulls, the hero seam), shadows only lift what floats. Livery panels have **no borders** (`border: 0`); the frozen base's card borders are overridden away on screen.

### Shadow Vocabulary
- **Rest** (`--shadow-1`: `0 1px 3px rgb(18 32 58 / 8%)` light / `0 1px 3px rgb(0 0 0 / 45%)` dark): panels and list cards at rest.
- **Float** (`--shadow-2`: `0 12px 32px -14px rgb(18 32 58 / 25%)` light / `0 12px 32px -14px rgb(0 0 0 / 60%)` dark): the hero search card, forms, panel hover, the focused skip link.

### Named Rules
**The Two Shadows Rule.** Only `--shadow-1` and `--shadow-2` exist. Hover promotes a panel from 1 to 2; nothing invents a third value, and hover never translates panels (the frozen base's `translateY` lift is neutralized).

## Shapes

Hull curves. The radius scale is `--radius-s` 6px (zebra rows), `--radius-m` 10px (list cards, skip link), `--radius-l` 16px (panels, forms, favorites card), and full pills (999px) for every small action — links, buttons, theme toggle, favorite star.

The signature silhouette is the **bow corner**: forecast panels take `border-radius: var(--radius-l) var(--radius-l) var(--radius-l) 2.5rem` — three 16px corners and one 2.5rem sweep at the bottom-left, like a bow cutting water. Panels set `overflow: hidden` so the header band is clipped by the curve.

Weather icons are duotone line art (24×24 viewBox, 2px round stroke, `currentColor` ink) with one colored `wi-part` per icon: sun/moon fill `--sun`, rain strokes `--primary`, snow fills `--primary`, the bolt fills `--hot`. Print keeps them monochrome (`currentColor` black); the 1em base box is unscoped because print geometry depends on it.

### Named Rules
**The No-Ruled-Lines Rule.** On screen, no ruled row dividers and no ruled-paper grammar anywhere — the frozen base's `border-top` rows are zeroed and zebra tinting carries the rhythm. Ruled lines are the print bulletin's identity, not the screen's.

## Components

### Chrome Band Masthead (`.site-header`)
- **Character:** the sponsor stripe across the top of the hull. Never printed (base `display: none`, shown only in `@media screen`).
- **Style:** solid `--primary` band, 0.8rem 1.25rem padding, flex space-between.
- **Brand:** white, 800, `font-stretch: 105%`, 1.25rem, -0.02em.
- **Nav links:** white at 85%, 600, 0.9rem, hover to full white; padding/negative-margin trick guarantees ≥24px hit areas (WCAG 2.5.8) without moving layout.
- **Theme toggle:** 2.2rem circle button, 1.5px white/45% border, sun-with-half-fill icon. Three states cycled by `assets/controllers/theme_controller.js` (auto → light → dark), persisted as `meteoprint.theme` in localStorage, stamped on `<html data-theme>`; icon parts hide per state (`data-theme-state`).

### Hero (homepage)
- **Style:** `--accent-strong` livery block directly under the `--primary` masthead (the deeper blue keeps the seam visible). Title and subtitle in ground color (`var(--bg)`, subtitle at 85% mix).
- **Search card:** floats on the block — `--surface`, no border, `--radius-l`, `--shadow-2`.
- **Motion:** the page's one authored moment — title, subtitle, and form settle upward 12px over 0.5s (`cubic-bezier(0.22, 1, 0.36, 1)`, staggered 0 / 0.07s / 0.14s), entirely inside `prefers-reduced-motion: no-preference`.

### Buttons
- **Primary** (`.home__submit`, `.weather-error__retry`): `--primary` fill, ground-color text (~6.9:1 light, ~5.5:1 dark), full pill, 700, -0.01em; hover deepens to `--accent-strong`; active nudges down 1px.
- **Focus:** every interactive element gets the lime signal — `outline: 3px solid var(--lime); outline-offset: 2px` on `:focus-visible` (and `:focus-within` for the TomSelect control).

### Pill Links (`.forecast__back`, `.forecast__directory`, `__view-switch`, directory/legal back links)
- **Style:** full pill, `color-mix(in srgb, var(--primary) 12%, transparent)` field, `--accent-strong` text, 600, 0.85rem; hover raises the mix to 22%. No underlines.

### Forecast Panels (`.day`, `.hours`)
- **Hull:** tinted surface (`color-mix` 94% surface + primary), no border, bow corner (`var(--radius-l) ×3 + 2.5rem`), `--shadow-1` (hover `--shadow-2`), `overflow: hidden`.
- **Header band:** bleeds edge-to-edge via negative margins; **today wears `--hot-band` coral, tomorrow (`.day:nth-child(2)`) wears `--primary` blue**; band text and date are ground-colored (date at 88% mix); 800, 1.2rem.
- **Rows:** no ruled dividers; even rows zebra at 6% primary, hover at 10%, `--radius-s`.

### Wind Row (the signature)
- **Grammar:** notation, not a gauge. A meteorological **wind barb** (`templates/weather/_wind_barb.svg.twig`: pennant = 50 kn, full feather = 10 kn, half feather = 5 kn, calm = circle; composed by `App\Weather\Wind::barbs()`, speed rounded to nearest 5 kn) drawn in `--primary`, 2em, rotated to the bearing the wind blows *from* (inline style on canonical pages; one of 16 bucket classes at 22.5° steps on AMP, which forbids inline styles).
- **Figures:** knots lead in bold ink (700, 1.1rem — rivaling the temperature); gusts recede in muted 400 0.9rem; ahead of the degrees sits the **French compass point** (`Wind::cardinal()`, 16-wind rose, marine notation: O/SO/NO/OSO… — Ouest is O, never W) in 700 at 0.85rem.
- **Print bridge:** the compass point and barb are screen-only (`display: none` base); paper keeps its frozen ↓ glyph, which is in turn hidden on screen.

### Favorites
- **Star pill** (`.forecast__favorite`): same tinted-pill anatomy as the links; starred (`aria-pressed="true"`) switches the field to 18% lime (confirmation) and fills the star outline with `--sun`.
- **Favorites card** (`.home__favorites`): surface card, `--radius-l`, coral (`--hot`) section heading, zebra rows, coral-tinted delete pills, and the lime "go" pill — 22% lime field with **ink** text (the always-visible lime role).

### Inputs / Fields
- **Style:** ground-colored field (`var(--bg)`), ink text and caret, `--line` hairline, 0.65rem radius, 1.15rem text. TomSelect overrides deliberately stack selectors to specificity (0,5,0) to beat the vendor sheet in dark mode.
- **Focus:** the lime outline (see Buttons). Dropdowns take `--surface` / `--paper` and ink text.
- **Labels:** sr-only in the hero search (the hero copy is the context); fully restored to visible 600/0.9rem blocks on the custom-spot form.

### Footer (`.site-footer`)
- Mirror of the masthead: `--primary` band, white-85% text, white links.

### Error Page (`.weather-error`)
- Centered line-art scene (8.5rem icon, ink strokes, `--primary` sea line), 800 title, muted lead, primary pill retry. The bolt flickers like distant lightning (3.4s keyframe dipping to 0.25 opacity) — the page's only moving part, reduced-motion-guarded.

## Do's and Don'ts

### Do:
- **Do** keep all new styling inside `@media screen` (or a base `display: none` for screen-only elements): the printed A4 output is byte-frozen under e2e snapshot guard, and the legacy `:root` tokens at the top of `app.css` (lines 1–8), the unscoped base rules, and the `@media print` blocks exist so print keeps resolving them. Never move the livery tokens out of `@media screen`.
- **Do** edit the dark token set in **both** declarations (`@media (prefers-color-scheme: dark)` + `:root:not([data-theme="light"])`, and `:root[data-theme="dark"]`) and keep them byte-identical.
- **Do** stay AMP-safe in any CSS that reaches forecast pages: no inline `style` attributes in shared partials (use the 16 `slot__arrow--dir-*` bucket classes), no `!important`, legacy `max-width` media notation only (no range syntax), total inlined CSS ≤ 75 KB.
- **Do** use strict one-level BEM (`block__element`, `block__element--modifier`) and keep test-asserted selectors (`.day`, `.slot`, `.hour`, `.forecast__*`, panel ids) stable — e2e snapshots and functional tests assert them.
- **Do** give colored bands and blue buttons ground-colored text (`var(--bg)`), use `color-mix` tints of the role colors for fields and zebras, and set tabular numerals on every figure.
- **Do** guard every animation with `@media (prefers-reduced-motion: no-preference)` and keep ≥24px hit areas via the padding/negative-margin pattern.

### Don't:
- **Don't** draw wind (or anything) as a gauge, meter, or bar — a user-confirmed ban. Wind is barb notation plus numerals.
- **Don't** use `text-transform: uppercase` — a user-confirmed ban; the livery is lowercase everywhere on screen.
- **Don't** reintroduce ruled lines as a screen device — no `border-top` row dividers, no ruled-paper grammar; zebra tinting carries row rhythm. (Ruled lines remain the *print* bulletin's frozen identity.)
- **Don't** put borders on livery panels, invent a third shadow, or translate panels on hover.
- **Don't** anglicize the compass — the bulletin is French marine notation (O, SO, NO), and printed bulletin content stays French-only regardless of UI locale.
- **Don't** restyle anything inside the `@media print` blocks or the frozen base zone without explicit sign-off (PRODUCT.md: print changes need validation with real users).
