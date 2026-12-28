---
name: Meteoprint
description: Print-first regatta weather bulletins; on screen, a flat lake landscape cut from straight-edged facets.
colors:
  ink: "#114079"
  ink-deep: "#0b2a52"
  muted: "#46627f"
  ground: "#ffffff"
  surface: "#ffffff"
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
  headline-weather:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(2.1rem, 4.4vw, 3.75rem)"
    fontWeight: 850
    lineHeight: 1
    letterSpacing: "-0.035em"
  section:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "clamp(2rem, 3.6vw, 3.1rem)"
    fontWeight: 850
    lineHeight: 1.05
    letterSpacing: "-0.03em"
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
  figure-hourly:
    fontFamily: "Archivo, system-ui, -apple-system, Segoe UI, Roboto, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 850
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
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0.8rem 1.15rem"
  search-bar:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    height: "4.75rem"
  directory-tile:
    backgroundColor: "{colors.zebra}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "0.85rem 1.1rem"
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

Values below read light / night. The frontmatter holds the light set.

### Ground and text
- **Ink** (`--ink`, #114079 / #e6f1f7): all text.
- **Action** (`--action`, #114079 / #7dd3ea; hover `--action-hover`, #0b2a52 / #b5e7f2; text `--on-action`, #ffffff / #081527): fill of primary actions. Ink by day, lit water by night.
- **Muted** (`--muted`, #46627f / #a3bccd): data source line, placeholders, field borders. Not for weather data.
- **Ground** (`--bg`, #ffffff / #081527) and **Sky** (`--sky`, #e4f6ef / #0d2038): page ground; header, page heads and FAQ.
- **Surface** (`--surface`, #ffffff / #1b3a5e): the search bar, its suggestions and secondary actions. By day it equals the ground; by night it is what lifts a control off the sky, so never swap one for the other.
- **Zebra** (`--zebra`, #f1f9f6 / #0e2138): every other weather row, and directory tiles.
- **Link blue** (`--accent`, #166d96 / #7dd3ea): wind barbs, step numbers, the sea on the error page. Despite its name, no link uses it: links keep the text color and carry an underline, or a button shape.
- **Line** (`--line`) belongs to paper. No screen element shows it: rows are separated by zebra tint.

### Scenery
- **Facets** (`--facet-clear` #6dcfe3 / #1b4a6b, `--facet-deep` #3fb2d2 / #16395c, `--facet-mist` #abe3dd / #17405a, `--facet-haze` #85d4de / #14344f): translucent sky shapes, at 60% opacity, or 42% for deep and haze.
- **Hills** (`--hill` #54c164 / #1f6a4a, `--hill-lit` #79cd5e / #2c8257) and **water** (`--water` #45b5d4 / #17567a, `--water-lit` #66dce9 / #1f6d90, `--water-deep` #2c9fc4 / #114463).
- **Mark**: its colors (#3fb2d2, #54c164, #114079 on white) are fixed in both themes. In the footer the main sail takes the text color and the jib turns lime (#9fd622), because the green one would vanish on the meadow.

### Panels
Each panel fill has its own text token; always use the pair.
- **Meadow** (`--meadow` #54c164 / #1a5b41, with `--on-meadow` #0b2a52 / #eefaf3): favorites panel and footer.
- **Deep** (`--deep` #114079 / #0c2c55, with `--on-deep` #ffffff / #eaf4fb): departments panel.
- **Shallow** (`--shallow` #a9e3ee / #154763, with `--on-shallow` #0b2a52 / #e6f1f7): hourly panel.

### Signals
- **Sun** (`--sun`, #e9a800 / #ffc94d): sun and moon icon parts, starred favorite.
- **Alert** (`--hot`, #c92a3d / #ff8d98): lightning bolt, form errors.
- **Rain** (`--rain`, #2c9fc4 / #6fc7e2): rain and snow icon parts.

### Named rules
**The Calm Figures Rule.** No color field behind weather data beyond the zebra tint. On weather pages, scenery stays in the head strip, and the footer drops its hills for a plain sky band.

**The Pair Rule.** Text on a panel uses that panel's `--on-*` token, and the panel sets `--focus` to the same color so focus rings stay visible.

**The Two Declarations Rule.** The dark set is declared twice in `assets/styles/app.css` (auto path, guarded by `:root:not([data-theme="light"])`, and pinned path `:root[data-theme="dark"]`). Change both, identically.

## Typography

**Archivo variable** only (self-hosted, weight 100 to 900; its width axis is loaded but unused), declared in `templates/partials/_font_face.html.twig`.

- **Display** (homepage title): one word per line at every width (`max-width: min-content`). The first line is weight 300, the rest 850.
- **Headline** (page h1): 850, up to 4.5rem, at most 22 characters wide. On weather pages it stops at 3.75rem and takes the full width, so a long club name leaves the first row on the first screen.
- **Section** (reading part of the homepage): 850, up to 3.1rem.
- **Title** (days, homepage panels, directory sections): 850, about 1.8 to 2.5rem.
- **Figure** (knots): 850, 2.8rem in daily rows, 1.75rem in hourly rows.
- **Row text**: time 700, temperature 700 (1.4rem daily, 1.2rem hourly), gusts 450 under the knots, bearing 600.
- **Body**: 400, 1.12rem, at most 62ch. Labels and navigation sit between 600 and 750.

**The No Uppercase Rule.** No `text-transform: uppercase` anywhere on screen (user-confirmed ban).

**The Tabular Rule.** Every weather figure, postcode and coordinate uses tabular numerals.

## Layout

- One gutter for everything: `--gutter: max(1.25rem, calc((100% - 82rem) / 2))`. Backgrounds run full width, content aligns to the gutter, text is left-aligned.
- **Homepage:** search on the left of the sky, printed sheet on the right, fleet on the water, three panels, then the reading part.
- **Daily bulletin:** today and tomorrow side by side, like the A4 sheet; stacked below 75rem.
- **Hourly bulletin:** 06:00 to 13:00 then 14:00 to 20:00 in two columns; one column below 75rem.
- **Row density:** daily rows are at least 6.1rem high, hourly rows 3.9rem. Zebra bands overhang the text by 1rem on each side, so figures stay on the gutter.
- **Phone rows** (at most 40rem): slot over weather label, icon over temperature, knots over gusts, barb over bearing.
- Breakpoints: 75rem, 62rem (homepage panels stack), 40rem. Always `max-width` notation: the AMP parser rejects range syntax.

## Elevation & Depth

Flat. Only two things cast a shadow: paper (`--shadow-paper`, the bulletin images) and the search bar with its suggestions (`--shadow-float`). Hover never lifts anything: it changes a tint.

## Shapes

Straight cuts only, radius 0. The signature is the slanted edge, on primary buttons, on panel joints and on hills.

**The Focus-Safe Cut Rule.** Slants on controls are painted by a `::before` with `clip-path`, never on the control itself: clipping the element would clip its focus ring.

**The No Seam Rule.** Homepage panel backgrounds extend under their left neighbour, so the slanted edge always covers a straight one and no gap can open.

## Components

- **Mark** (`templates/partials/_mark.svg.twig`): main sail, jib, and a printed sheet where the spinnaker would fly. Favicon and app icons use the same drawing. The logo in the printed footer is the older one, frozen.
- **Header / footer** (`templates/partials/_site_header.html.twig`, `_site_footer.html.twig`): shared by canonical and AMP layouts. The header is transparent and floats over the page head, so facets rise behind it: every page must open on a sky-colored block that reserves `--header-height` (4.7rem, 4.1rem on phones). Its links underline on hover. AMP passes `amp: true`, which removes the theme switch.
- **Theme switch**: one 2.5rem icon button cycling auto, light, dark. Auto draws half a disc with rays, light only the rays, dark only the half disc.
- **Page head** (`templates/partials/_lake_head.svg.twig` as first child of the `*__head` block): sky facets that keep their proportions, plus a shore that stretches to any width.
- **Primary action**: `--action` fill, slanted right edge (`.forecast__print`, `.home__submit`, `.weather-error__retry`), `--action-hover` on hover. One per page head. The favorites panel has its own version, filled with `--on-meadow`.
- **Secondary action**: plain rectangle in surface color (view switch, department, star, back). Hover mixes in 22% of `--facet-deep`.
- **Favorite star**: a secondary action holding an outlined star, filled with `--sun` when `aria-pressed="true"`.
- **Search bar**: surface color, no inner border, no caret; the button's slanted left edge is the separator. Suggestions are grouped under sky-colored headings. Validation messages hang below it in `--hot`.
- **Form field** (`.spot-new__field`): the only bordered control, 1.5px in `--muted`, with a visible label above.
- **Homepage panels**: favorites, departments, hourly example. Links inside underline, and the underline thickens to 3px on hover.
- **Weather page head**: the name takes the full width because club names run long; print comes first in the actions, then the other view.
- **Weather row** (`.slot`, `.hour`): time, icon with label, temperature, knots over gusts, wind barb with compass point and bearing.
- **Wind barb** (`templates/weather/_wind_barb.svg.twig`): the wind graphic, in link blue. Pennant 50 knots, full feather 10, half 5, open circle for calm; the staff points to where the wind comes from.
- **Directory tile**: zebra-tinted, the whole tile is the link target. Hover mixes in 20% of `--facet-deep`.
- **Fleet** (`templates/homepage/_lake.svg.twig`): decorative. It never encodes a forecast, so the homepage needs no weather data and stays cacheable.

### States
- **Focus:** a 3px solid `--focus` outline, 2px away, on every link, button and field. It is ink by day and sun by night; panels and the footer replace it with their own text color.
- **Hover:** tint changes ease over 0.15s. Text links underline or thicken their underline.
- **Error:** `--hot` text next to the field. **Loading:** plain text in the row area, no spinner.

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
