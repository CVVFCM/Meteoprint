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

<!-- impeccable:design-map -->
Name: Meteoprint
Colors: primary: link-blue #166d96; secondary: meadow #54c164; tertiary: shallow #a9e3ee; neutral: ink #114079; primary: water #45b5d4; primary: water-lit #66dce9; primary: water-deep #2c9fc4 (+15 more in the sidecar)
Fonts: Archivo (display, headline, headline-weather, section, title, figure, figure-hourly, body)
Type sizes: display clamp(3rem, 6.6vw, 6rem), headline clamp(2.3rem, 5.4vw, 4.5rem), headline-weather clamp(2.1rem, 4.4vw, 3.75rem), section clamp(2rem, 3.6vw, 3.1rem) (+4 more in the frontmatter)
Radius: none 0
North Star: the club lake.
Rules:
- The Calm Figures Rule. No color field behind weather data beyond the zebra tint.
- The Pair Rule. Text on a panel uses that panel's `--on-*` token, and the panel sets `--focus` to the same color so focus rings stay visible.
- The Two Declarations Rule. The dark set is declared twice in `assets/styles/app.css` (auto path, guarded by `:root:not([data-theme="light"])`, and pinned path `:root[data-theme="dark"]`).
- The No Uppercase Rule. No `text-transform: uppercase` anywhere on screen (user-confirmed ban).
- The Tabular Rule. Every weather figure, postcode and coordinate uses tabular numerals.
- The Focus-Safe Cut Rule. Slants on controls are painted by a `::before` with `clip-path`, never on the control itself: clipping the element would clip its focus ring.
- The No Seam Rule. Homepage panel backgrounds extend under their left neighbour, so the slanted edge always covers a straight one and no gap can open.
Don't:
- Don't draw wind as a gauge, meter or bar (user-confirmed ban).
- Don't use ruled lines between rows (user-confirmed ban).
- Don't put colored fields behind weather figures.
- Don't round corners or add a third shadow.
- Don't use the club's logo, or present the site as the club's.
- Don't touch print rules without explicit sign-off.
Do:
- Do keep all styling inside `@media screen`, or behind an unscoped `display: none` for screen-only elements.
- Do stay AMP-safe in shared CSS: no `!important`, no inline `style`, `max-width` queries only, and under 75,000 bytes in total.
- (+2 more)
Components (15): Mark, Theme switch, Page head, Primary action, Secondary action, Favorite star, Search bar, Form field, Homepage panels, Weather page head, Weather row, Wind barb, Directory tile, Fleet, Motion
Map: templates/base.html.twig
Map: assets/styles/app.css
Map: templates/partials/_font_face.html.twig
Map: templates/partials/_mark.svg.twig
Map: templates/partials/_site_header.html.twig
Map: templates/partials/_lake_head.svg.twig
Map: templates/weather/_wind_barb.svg.twig
Map: templates/homepage/_lake.svg.twig
Full: .impeccable/design-full.md (read a section when you need its detail)
