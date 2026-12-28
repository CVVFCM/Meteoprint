---
name: Meteoprint
description: Print-first regatta weather bulletins; on screen, a flat lake landscape cut from straight-edged facets.
colors:
  ink: "#114079"
  ink-deep: "#0b2a52"
  muted: "#46627f"
  ground: "#ffffff"
  sky: "#e4f6ef"
  zebra: "#f1f9f6"
  link-blue: "#166d96"
  meadow: "#54c164"
  hill-lit: "#79cd5e"
  water: "#45b5d4"
  water-lit: "#66dce9"
  water-deep: "#2c9fc4"
  shallow: "#a9e3ee"
  facet-clear: "#6dcfe3"
  facet-deep: "#3fb2d2"
  facet-mist: "#abe3dd"
  facet-haze: "#85d4de"
  sun: "#e9a800"
  alert: "#c92a3d"
  night-ground: "#081527"
  night-sky: "#0d2038"
typography:
  display:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(3rem, 6.6vw, 6rem)"
    fontWeight: 850
    lineHeight: 0.98
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(2.3rem, 5.4vw, 4.5rem)"
    fontWeight: 850
    lineHeight: 1
    letterSpacing: "-0.035em"
  title:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(2rem, 2.9vw, 2.5rem)"
    fontWeight: 850
    letterSpacing: "-0.03em"
  figure:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "2.8rem"
    fontWeight: 850
    lineHeight: 1
    letterSpacing: "-0.03em"
  body:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "1.12rem"
    fontWeight: 400
    lineHeight: 1.55
rounded:
  none: "0"
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.ground}"
    rounded: "{rounded.none}"
    padding: "0.8rem 1.9rem 0.8rem 1.3rem"
  button-primary-hover:
    backgroundColor: "{colors.ink-deep}"
  button-secondary:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0.8rem 1.15rem"
  panel-favorites:
    backgroundColor: "{colors.meadow}"
    textColor: "{colors.ink-deep}"
  panel-departments:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.ground}"
  panel-hourly:
    backgroundColor: "{colors.shallow}"
    textColor: "{colors.ink-deep}"
---

# Design System: Meteoprint, « Le Plan d'eau »

<!-- Recorded from the built code. Direction contract: HTML comment, first child of
     <body>, templates/base.html.twig (seed 91775a82, user-picked merge).
     This file replaces « La Livrée ». -->

## Overview

**Creative North Star: the club lake.**

The interface is a landscape: sky, hills, water. It takes its flat translucent facets, greens and lake blues from the CVVFCM brochure, without wearing the club's name or logo. Meteoprint is a tool made by the club, not the club's site: the only mention is one line in the footer.

Color belongs to scenery and to the homepage panels. Weather figures sit on plain ground. This split is deliberate and user-confirmed: a first round with colored weather pages was rejected as too colored.

Two themes share the tokens: light is the lake by day, dark is the lake at night. Auto follows `prefers-color-scheme`; a header switch can pin either, stamped on `<html data-theme>` by a pre-paint inline script in `templates/base.html.twig`.

Everything here is screen-only. The printed A4 bulletin is the product and is byte-frozen. It keeps resolving a legacy token set and never sees this system.

**Key characteristics:**
- Flat facets with straight cuts. No rounded corners, no gradients.
- One panel per job on the homepage; slanted edges join panels to each other and to the shore.
- The printed sheet is shown as soon as the homepage opens.
- Knots are the largest figure in every weather row.
- Light against very heavy Archivo in the hero, heavy everywhere else.

## Colors

### Ground and text
- **Ink** (`--ink`, #114079 / night #e6f1f7): all text, and the fill of primary actions in light (`--action`).
- **Muted** (`--muted`, #46627f / #a3bccd): data source line, placeholders, field borders. Not for weather data.
- **Ground** (`--bg`, #ffffff / #081527) and **Sky** (`--sky`, #e4f6ef / #0d2038): page ground; header, page heads and FAQ.
- **Zebra** (`--zebra`, #f1f9f6 / #0e2138): every other weather row, and directory tiles.
- **Link blue** (`--accent`, #166d96 / #7dd3ea): links on plain ground, wind barbs, step numbers.

### Scenery
- **Facets** (`--facet-clear`, `--facet-deep`, `--facet-mist`, `--facet-haze`): translucent sky shapes.
- **Hills** (`--hill`, `--hill-lit`) and **water** (`--water`, `--water-lit`, `--water-deep`).

### Panels
Each panel fill has its own text token; always use the pair.
- **Meadow** (`--meadow` / `--on-meadow`): favorites panel and footer.
- **Deep** (`--deep` / `--on-deep`): departments panel.
- **Shallow** (`--shallow` / `--on-shallow`): hourly panel.

### Signals
- **Sun** (`--sun`, #e9a800 / #ffc94d): sun and moon icon parts, starred favorite.
- **Alert** (`--hot`, #c92a3d / #ff8d98): lightning bolt, form errors.
- **Rain** (`--rain`): rain and snow icon parts.

### Named rules
**The Calm Figures Rule.** No color field behind weather data beyond the zebra tint. On weather pages, scenery stays in the head strip, and the footer drops its hills for a plain sky band.

**The Pair Rule.** Text on a panel uses that panel's `--on-*` token, and the panel sets `--focus` to the same color so focus rings stay visible.

**The Two Declarations Rule.** The dark set is declared twice in `assets/styles/app.css` (auto path, guarded by `:root:not([data-theme="light"])`, and pinned path `:root[data-theme="dark"]`). Change both, identically.

## Typography

**Archivo variable** only (self-hosted, wght 100 to 900), declared in `templates/partials/_font_face.html.twig`.

- **Display** (homepage title): one word per line at every width (`max-width: min-content`). The first line is weight 300, the rest 850.
- **Headline** (page h1): 850, up to 4.5rem.
- **Title** (days, sections): 850, about 2 to 2.5rem.
- **Figure** (knots): 850, 2.8rem in daily rows, 1.75rem in hourly rows.
- **Body**: 400, 1.12rem, at most 62ch.

**The No Uppercase Rule.** No `text-transform: uppercase` anywhere on screen (user-confirmed ban).

**The Tabular Rule.** Every weather figure, postcode and coordinate uses tabular numerals.

## Layout

- One gutter for everything: `--gutter: max(1.25rem, calc((100% - 82rem) / 2))`. Backgrounds run full width, content aligns to the gutter, text is left-aligned.
- **Homepage:** search on the left of the sky, printed sheet on the right, fleet on the water, three panels, then the reading part.
- **Daily bulletin:** today and tomorrow side by side, like the A4 sheet; stacked below 75rem.
- **Hourly bulletin:** 06:00 to 13:00 then 14:00 to 20:00 in two columns; one column below 75rem.
- **Phone rows** (at most 40rem): slot over weather label, icon over temperature, knots over gusts, barb over bearing.
- Breakpoints: 75rem, 62rem (homepage panels stack), 40rem. Always `max-width` notation: the AMP parser rejects range syntax.

## Elevation & Depth

Flat. Only two things cast a shadow: paper (`--shadow-paper`, the bulletin images) and the search bar with its suggestions (`--shadow-float`).

## Shapes

Straight cuts only, radius 0. The signature is the slanted edge, on primary buttons, on panel joints and on hills.

**The Focus-Safe Cut Rule.** Slants on controls are painted by a `::before` with `clip-path`, never on the control itself: clipping the element would clip its focus ring.

**The No Seam Rule.** Homepage panel backgrounds extend under their left neighbour, so the slanted edge always covers a straight one and no gap can open.

## Components

- **Mark** (`partials/_mark.svg.twig`): main sail, jib, and a printed sheet where the spinnaker would fly. Favicon and app icons use the same drawing. The logo in the printed footer is the older one, frozen.
- **Header / footer** (`partials/_site_header.html.twig`, `_site_footer.html.twig`): shared by canonical and AMP layouts. The header is transparent and floats over the page head, so facets rise behind it: every page must open on a sky-colored block that reserves `--header-height`. AMP passes `amp: true`, which removes the theme switch.
- **Page head** (`partials/_lake_head.svg.twig` as first child of the `*__head` block): sky facets that keep their proportions, plus a shore that stretches to any width.
- **Primary action**: ink fill, slanted right edge (`.forecast__print`, `.home__submit`, `.weather-error__retry`).
- **Secondary action**: plain rectangle in surface color (view switch, department, star, back).
- **Search bar**: white, no inner border, no caret; the button's slanted left edge is the separator. Validation messages hang below it.
- **Weather page head**: the name takes the full width because club names run long; print comes first in the actions, then the other view.
- **Weather row** (`.slot`, `.hour`): time, icon with label, temperature, knots over gusts, wind barb with compass point and bearing.
- **Directory tile**: zebra-tinted, the whole tile is the link target.
- **Fleet** (`homepage/_lake.svg.twig`): decorative. It never encodes a forecast, so the homepage needs no weather data and stays cacheable.

### Motion
One authored moment: on the homepage the boats sail in (2.6s and 3.4s, exponential ease-out). The error page's lightning flickers. Both are inside `prefers-reduced-motion: no-preference`.

## Do's and Don'ts

### Do:
- **Do** keep all styling inside `@media screen`, or behind an unscoped `display: none` for screen-only elements. The `:root` values at the top of `app.css`, the unscoped base rules and the `@media print` blocks belong to paper.
- **Do** stay AMP-safe in shared CSS: no `!important`, no inline `style`, `max-width` queries only, and under 75,000 bytes in total. The hourly AMP page is the heaviest and a functional test guards it.
- **Do** keep test-asserted selectors stable (`.day`, `.slot`, `.hour`, `.forecast__*`, `.home__favorites*`).
- **Do** use French marine notation (O, SO, NO).

### Don't:
- **Don't** draw wind as a gauge, meter or bar (user-confirmed ban). Wind is a barb plus numerals.
- **Don't** use ruled lines between rows (user-confirmed ban). Zebra tint carries the rhythm.
- **Don't** put colored fields behind weather figures.
- **Don't** round corners or add a third shadow.
- **Don't** use the club's logo, or present the site as the club's.
- **Don't** touch print rules without explicit sign-off.
