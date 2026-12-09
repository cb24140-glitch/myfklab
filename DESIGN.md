---
name: MyFKLab
description: Lab operations for the Faculty of Computing, UMPSA. A navy rail holds still while warm paper work areas change beneath it.
colors:
  navy-deep: "#08131f"
  navy-rail: "#0c1c2c"
  navy-rail-raise: "#112538"
  navy-rail-active: "#16304a"
  navy-slate: "#234259"
  navy-mist-faint: "#8aa0b2"
  navy-mist: "#9db1c1"
  navy-frost: "#e6eef3"
  teal-ink: "#0e6b65"
  teal-ink-deep: "#0b5853"
  teal-focus: "#12807a"
  teal-wash: "#d8eeea"
  teal-whisper: "#ecf7f5"
  mint-rail-focus: "#7fd6b8"
  mint-selection: "#c4eedd"
  mint-soft: "#e1f6ed"
  paper-sheet: "#fcfbf8"
  paper-canvas: "#f6f4ef"
  paper-well: "#eeebe3"
  paper-edge: "#cfc8ba"
  ink: "#13212e"
  ink-soft: "#4a5866"
  ink-faint: "#5b6774"
  ink-control-line: "#7f8994"
  ink-disabled: "#a3abb3"
  hairline: "rgb(19 33 46 / 0.09)"
  hairline-strong: "rgb(19 33 46 / 0.16)"
  rail-line: "rgb(230 238 243 / 0.09)"
  status-ok: "#1d6e4a"
  status-ok-soft: "#e3f3ea"
  status-warn: "#7f5200"
  status-warn-soft: "#fbf0d9"
  status-bad: "#a8231b"
  status-bad-soft: "#fbe7e4"
  status-info: "#1f5a92"
  status-info-soft: "#e4eef8"
  meter: "#12807a"
  meter-track: "#d8eeea"
  meter-neutral: "#4f6b82"
  dark-canvas: "#0b1621"
  dark-sheet: "#111f2c"
  dark-well: "#172736"
  dark-ink: "#e6edf2"
  dark-ink-soft: "#b6c4cf"
  dark-ink-faint: "#91a3b2"
  dark-ink-disabled: "#5d6f7f"
  dark-control-line: "#6a7f91"
  dark-accent: "#8fdcc2"
  dark-accent-hover: "#b2e9d6"
  dark-on-accent: "#06212a"
  dark-focus: "#7fd6b8"
  dark-rail: "#0e1b28"
  dark-rail-raise: "#142435"
  dark-rail-active: "#1a2e42"
  dark-status-ok: "#7ad3a5"
  dark-status-warn: "#f0c27a"
  dark-status-bad: "#f2a08c"
  dark-status-info: "#93c2f0"
typography:
  display:
    fontFamily: "Newsreader, Newsreader Fallback, Charter, Bitstream Charter, Georgia, serif"
    fontSize: "2.25rem"
    fontWeight: 500
    lineHeight: "2.5rem"
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "Newsreader, Newsreader Fallback, Charter, Bitstream Charter, Georgia, serif"
    fontSize: "1.75rem"
    fontWeight: 500
    lineHeight: "2.125rem"
    letterSpacing: "-0.02em"
  title-lg:
    fontFamily: "Newsreader, Newsreader Fallback, Charter, Bitstream Charter, Georgia, serif"
    fontSize: "1.375rem"
    fontWeight: 500
    lineHeight: "1.75rem"
    letterSpacing: "-0.012em"
  title:
    fontFamily: "Newsreader, Newsreader Fallback, Charter, Bitstream Charter, Georgia, serif"
    fontSize: "1.125rem"
    fontWeight: 500
    lineHeight: 1.3
    letterSpacing: "-0.005em"
  body-lg:
    fontFamily: "Geist, system-ui, Helvetica Neue, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 400
    lineHeight: "1.625rem"
  body:
    fontFamily: "Geist, system-ui, Helvetica Neue, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: "1.5rem"
  body-sm:
    fontFamily: "Geist, system-ui, Helvetica Neue, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: "1.25rem"
  label:
    fontFamily: "Geist, system-ui, Helvetica Neue, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: "1rem"
  micro:
    fontFamily: "Geist, system-ui, Helvetica Neue, sans-serif"
    fontSize: "0.6875rem"
    fontWeight: 500
    lineHeight: "1rem"
  tag:
    fontFamily: "Geist Mono, ui-monospace, SF Mono, monospace"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1
    letterSpacing: "0.01em"
    fontFeature: "tnum, zero"
rounded:
  xs: "4px"
  sm: "6px"
  md: "8px"
  lg: "12px"
  xl: "16px"
  full: "999px"
spacing:
  gutter-phone: "16px"
  gutter-tablet: "24px"
  gutter-desktop: "32px"
  card-phone: "20px"
  card: "24px"
  stack-sm: "8px"
  stack-md: "16px"
  stack-lg: "24px"
  page-header-gap: "32px"
components:
  button-primary:
    backgroundColor: "{colors.teal-ink}"
    textColor: "#ffffff"
    typography: "{typography.body-sm}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "40px"
  button-primary-hover:
    backgroundColor: "{colors.teal-ink-deep}"
  button-secondary:
    backgroundColor: "{colors.paper-sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "40px"
  button-secondary-hover:
    backgroundColor: "{colors.paper-canvas}"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.ink-soft}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "40px"
  button-ghost-hover:
    backgroundColor: "{colors.paper-well}"
    textColor: "{colors.ink}"
  button-danger:
    backgroundColor: "{colors.status-bad}"
    textColor: "#ffffff"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "40px"
  button-disabled:
    backgroundColor: "{colors.paper-well}"
    textColor: "{colors.ink-disabled}"
  button-sm:
    typography: "{typography.label}"
    padding: "0 12px"
    height: "32px"
  icon-button:
    textColor: "{colors.ink-soft}"
    rounded: "{rounded.md}"
    size: "40px"
  input:
    backgroundColor: "{colors.paper-canvas}"
    textColor: "{colors.ink}"
    typography: "{typography.body-sm}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "40px"
  input-focus:
    backgroundColor: "{colors.paper-sheet}"
  input-disabled:
    backgroundColor: "{colors.paper-well}"
    textColor: "{colors.ink-disabled}"
  card:
    backgroundColor: "{colors.paper-sheet}"
    rounded: "{rounded.lg}"
    padding: "{spacing.card}"
  badge:
    backgroundColor: "{colors.paper-well}"
    textColor: "{colors.ink-soft}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "0 8px"
    height: "22px"
  badge-ok:
    backgroundColor: "{colors.status-ok-soft}"
    textColor: "{colors.status-ok}"
  badge-warn:
    backgroundColor: "{colors.status-warn-soft}"
    textColor: "{colors.status-warn}"
  badge-bad:
    backgroundColor: "{colors.status-bad-soft}"
    textColor: "{colors.status-bad}"
  badge-info:
    backgroundColor: "{colors.status-info-soft}"
    textColor: "{colors.status-info}"
  asset-tag:
    backgroundColor: "{colors.paper-well}"
    textColor: "{colors.ink}"
    typography: "{typography.tag}"
    rounded: "{rounded.xs}"
    padding: "0 8px 0 14px"
    height: "22px"
  asset-tag-lg:
    typography: "{typography.body-sm}"
    padding: "0 10px 0 18px"
    height: "28px"
  segmented:
    backgroundColor: "{colors.paper-well}"
    rounded: "{rounded.md}"
    padding: "3px"
  segmented-option-selected:
    backgroundColor: "{colors.paper-sheet}"
    textColor: "{colors.ink}"
    height: "32px"
  notice:
    backgroundColor: "{colors.status-info-soft}"
    textColor: "{colors.status-info}"
    typography: "{typography.body-sm}"
    rounded: "{rounded.md}"
    padding: "12px 14px"
  rail:
    backgroundColor: "{colors.navy-rail}"
    textColor: "{colors.navy-frost}"
    width: "264px"
  rail-collapsed:
    width: "80px"
  rail-link:
    textColor: "{colors.navy-mist}"
    typography: "{typography.body-sm}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "40px"
  rail-link-hover:
    backgroundColor: "{colors.navy-rail-raise}"
    textColor: "{colors.navy-frost}"
  rail-link-active:
    backgroundColor: "{colors.navy-rail-active}"
    textColor: "{colors.mint-selection}"
  topbar:
    backgroundColor: "rgb(246 244 239 / 0.8)"
    height: "64px"
  bottombar:
    backgroundColor: "rgb(252 251 248 / 0.86)"
    height: "64px"
  bottombar-item-active:
    backgroundColor: "{colors.mint-soft}"
    textColor: "{colors.ink}"
  sheet-link-active:
    backgroundColor: "{colors.mint-soft}"
    textColor: "{colors.ink}"
---

# Design System: MyFKLab

## Overview

**Creative North Star: "The Lab Bench"**

MyFKLab is a working surface, not a showroom. A deep navy rail holds navigation still at the left edge while warm off-white work areas change under it, the way a bench stays put while the logbook pages turn. Paper-white sheets sit on a paper-toned canvas with soft navy-tinted shadows; teal ink appears only where the person can act, follow a link or see focus; soft mint marks where they are. Density is moderate and operational: lists, ruled tables and record details, read at a lab desk by staff and on a phone by students between classes.

Newsreader sets page and card headings, Geist carries every interface and body role, and Geist Mono sets technical identifiers, with tabular figures wherever numbers line up. Hierarchy comes from size, weight and ink tone, not from colour or decoration. The page title is the one place type is allowed to be large. Equipment codes and university IDs wear the system's signature, the asset tag: a die-cut paper label chip with a half-round notch, so identifiers read as physical labels rather than as more body text.

The world refuses the grey admin template: a white sidebar, a grid of coloured-icon cards, and KPI tiles leading every page. What is waiting for a decision comes first; counts are secondary context.

**Key Characteristics:**
- Navy rail (264px, collapsing to an 80px icon rail with short labels) over a warm paper canvas.
- Teal reserved for action, links and focus; mint reserved for selection and "you are here".
- Newsreader headings, Geist interface and body, Geist Mono identifiers; fixed rem scale, display tier only for the page title from 64rem.
- Light theme by default; a dark theme from the account menu, built from the same semantic tokens.
- One depth strategy: soft navy-tinted shadows for surfaces, hairlines for dividers.
- Restrained glass only on bars that float over scrolling content.
- Asset-tag identifiers for equipment codes and university IDs.
- Sentence case everywhere; status is always dot plus words, never colour alone.

> **Two layers, one product.** Everything above this note and the token block in the front matter describe the **production Phase 1 shell** as it ships today. The product owner has approved **Concept D** as the visual direction for the **Student experience** (see [Student experience direction](#student-experience-direction-concept-d)). It exists only as an isolated prototype, archived outside this repository by the project leader. The workspace has adopted the Logbook type pairing (Newsreader, Geist and Geist Mono) for every role; Concept D's reservation experience itself is not part of the application, and integrating it waits for a separate approval and for the Module 2 owner's agreement, because lab and slot reservation belongs to Module 2.

## Colors

A cool navy structure against warm paper, with one teal action voice and a soft mint for selection.

### Primary
- **Bench Teal** (teal-ink): primary buttons, links in running text, the input focus border, the caret and native accent colour. White text on it passes at 6.35:1. Its hover is **Deep Bench Teal** (teal-ink-deep).
- **Focus Teal** (teal-focus): the 2px focus outline (offset 2px) on paper surfaces; 4.35:1 against the canvas, above the 3:1 non-text floor.
- **Teal Wash / Teal Whisper** (teal-wash, teal-whisper): the 3px focus halo around inputs and the accent badge ground. Never a surface colour.

### Secondary
- **Navy Rail** (navy-rail): the desktop rail, the tablet drawer panel, the skip link and the phone brand mark. Rail text (navy-frost) reads at 14.69:1; secondary rail text (navy-mist) at 7.79:1; group labels and the unit line (navy-mist-faint) at 6.36:1.
- **Rail Raise** (navy-rail-raise): the gliding hover highlight in the rail and icon-button hover on navy.
- **Rail Active** (navy-rail-active): the current-page pill in the rail, carrying a faint mint inner hairline.
- **Navy Slate** (navy-slate): avatar ground and the rail scrollbar thumb.
- **Navy Deep** (navy-deep): the overlay scrim base (at 42%) and the deepest overlay shadow tint.

### Tertiary
- **Mint Selection** (mint-selection): text selection on paper, the current rail link's text, the brand mark's ink. On the rail-active pill it reads at 10.68:1.
- **Mint Soft** (mint-soft): the current item's pill in the phone bottom bar and the current link in the More sheet.
- **Rail Mint** (mint-rail-focus): the focus outline on navy (rail, drawer, skip link), where teal would vanish.

### Neutral
- **Paper Canvas** (paper-canvas): the page background and the resting input ground. Like a logbook page.
- **Paper Sheet** (paper-sheet): cards, sheets, secondary buttons, the focused input, the segmented thumb.
- **Paper Well** (paper-well): recessed grounds: segmented track, ghost and icon-button hover, neutral badges, disabled controls, the asset tag's paper, skeletons.
- **Paper Edge** (paper-edge): the sheet drag handle and the page scrollbar thumb.
- **Ink** (ink): primary text, 14.87:1 on canvas.
- **Ink Soft** (ink-soft): secondary text, page descriptions, ghost-button text, 6.64:1.
- **Ink Faint** (ink-faint): tertiary text, column headers, hints, placeholders, breadcrumbs, 5.25:1 on canvas, 5.58:1 on sheet and 4.85:1 on the paper well.
- **Control Line** (ink-control-line): the 1px inset stroke of inputs (3.23:1, meeting the 3:1 non-text rule).
- **Ink Disabled** (ink-disabled): disabled text only; never information.
- **Hairline / Strong Hairline** (hairline, hairline-strong): navy-tinted dividers, table rules, the secondary-button outline. **Rail Line** (rail-line) is the same idea on navy.

### Status
- **OK** green, **Warn** amber-brown, **Bad** red, **Info** blue, each with its own soft ground. Each text-on-soft pair passes AA (5.40, 5.97, 6.04 and 6.09:1). Bad is also the danger button and the field-error colour; Info is also the inline notice.

### Named Rules
**The Teal Means Act Rule.** Teal appears only on things that can be pressed or followed, and on focus. A teal heading, teal icon decoration or teal panel is a bug.

**The Mint Means Here Rule.** Mint marks selection and the current location (rail text, bottom-bar pill, sheet link, text selection). It never marks success; success is the OK green.

**The Dot And Words Rule.** Status is shown as a dot plus a word on a soft ground. Colour alone never carries meaning.

### Themes
Light is the default. The account menu's **Dark theme** switch (`resources/js/shell/theme.js`) stores the choice per browser; an inline script in the layout applies it before first paint, and the change cross-fades (instant under reduced motion). `resources/css/design-system/dark.css` redefines the semantic tokens, so components carry no theme logic. The rail stays navy in both themes.

| Semantic token | Role | Light | Dark |
|---|---|---|---|
| `canvas` / `sheet` / `well` | page, cards, recessed grounds | paper-canvas / paper-sheet / paper-well | #0b1621 / #111f2c / #172736 |
| `ink` | primary text | ink (15.80:1 on sheet) | #e6edf2 (14.14:1) |
| `ink-soft` | secondary text | ink-soft (7.05:1) | #b6c4cf (9.38:1) |
| `ink-faint` | tertiary text | ink-faint (5.58:1; 4.85:1 on well) | #91a3b2 (6.44:1; 5.86:1 on well) |
| `ink-disabled` | disabled text only | ink-disabled | #5d6f7f |
| `hairline` / `hairline-strong` | dividers, outlines | ink at 9% / 16% | #e6edf2 at 9% / 16% |
| `control-line` | input strokes (3:1 non-text) | ink-control-line (3.43:1) | #6a7f91 (4.03:1) |
| `accent` / `accent-hover` | actions, links | teal-ink / teal-ink-deep | mint #8fdcc2 / #b2e9d6 |
| `on-accent` | text on the accent | white (6.35:1) | #06212a (10.47:1) |
| `accent-soft` | accent badge ground, focus halo | teal-whisper | mint at 13% |
| `focus` | focus outline | teal-focus | #7fd6b8 |
| `meter` / `meter-track` | data meters | teal-focus / teal-wash | #7fd6b8 / mint at 18% |
| `meter-neutral` | ranked bars | navy #4f6b82 | #8aa0b2 |
| `ok` / `warn` / `bad` / `info` | status text on its soft ground | 5.40 / 5.97 / 6.04 / 6.09:1 | 6.90 / 7.44 / 6.14 / 6.64:1 |

Shadows on dark collapse to a 1px light ring (depth comes from the surface steps), and the floating bars use dark glass.

## Typography

**Display Font:** Newsreader (variable, self-hosted in `public/fonts`; metric-matched Georgia fallback, then Charter, Georgia, serif) for page titles and card titles only
**Body Font:** Geist (variable, self-hosted; falls back to system-ui, Helvetica Neue, sans-serif) for every interface and body role
**Label/Mono Font:** Geist Mono (variable, self-hosted; falls back to ui-monospace, SF Mono, monospace) for equipment codes, QR references and university IDs only

The same three files serve the public pages; licences are in `public/fonts/LICENSES.txt`. Geist and Newsreader are preloaded by the workspace layout.

**Character:** Newsreader gives headings the authority of a printed logbook; Geist stays neutral and legible at the 14px working size; Geist Mono makes identifiers read as machine-issued codes. Labels, buttons and data never use the display face.

### Hierarchy
- **Display** (Newsreader 500, 36/40, -0.03em): the page title from 64rem only. The single large moment per page.
- **Headline** (Newsreader 500, 28/34, -0.02em): the page title from 48rem.
- **Title Large** (Newsreader 500, 22/28, -0.012em): the page title on phones.
- **Title** (Newsreader 500, 18, line height 1.3): card titles. Sheet titles and empty-state titles stay in Geist 600 at 16px.
- **Body Large** (18/26): record names on profile and lookup results.
- **Body** (400, 16/24): document default and page descriptions from 48rem (capped at 62ch).
- **Body Small** (400 to 500, 14/20): the working size: buttons, inputs, rail links, tables, breadcrumbs, field labels, notices.
- **Label** (500, 12/16): column headers, hints, badges, field errors, rail group labels, detail-list terms. Sentence case, no tracking.
- **Micro** (500, 11/16): bottom-bar labels, collapsed-rail short labels, the brand's unit line. Never for content.
- **Tag** (Geist Mono 500, 12, +0.01em, tabular figures and slashed zero): asset-tag identifiers only.

### Named Rules
**The Sentence Case Rule.** Every label, button, heading and navigation item is in sentence case ("Register equipment", "Waiting for your review"). This deliberately departs from Title Case conventions: it reads calmer in dense operational screens and keeps schema terms such as "Lab Technical Staff" distinct as proper names.

**The Tabular Figures Rule.** Tables and any `.num` value use tabular figures so counts, dates and IDs align in columns.

**The One Large Title Rule.** Only the page title reaches the display tier. Card headings stay at Title (18px).

This is the **Logbook** pairing from the approved Student direction (see [Student typography](#student-typography-logbook)), adopted by the workspace for all three roles.

## Layout

The shell is a grid with three regimes:

- **Below 48rem (phones):** a compact glass top bar (56px plus safe area) with the brand mark and, once the page heading scrolls away, the page title; a fixed glass bottom bar (64px plus safe area) with up to four destinations and a More item opening a bottom sheet. Main content reserves room for the bottom bar. Page actions stretch to full width.
- **48rem to 64rem (tablets):** a 64px top bar with a menu button and breadcrumbs; navigation lives in a left drawer (a native modal dialog, navy panel, `min(20rem, 86vw)` wide).
- **From 64rem (desktop):** a sticky full-height navy rail (264px) beside the content column; the rail collapses to 80px with an icon over a short label, and the state persists in localStorage. The top bar carries the collapse toggle, breadcrumbs, and the condensed page action.

Content is capped at 1200px (75rem) and centred inside the column. Gutters are 16px, 24px from 48rem and 32px from 64rem. The page header sits title-and-description left, actions right, aligned to the bottom, with 24px (32px from 48rem) below it. Cards pad 20px, 24px from 48rem; tables pad cells 14px by 16px with 20px/24px outer edges to align with card content. Spacing follows a 4px base, mostly 8/12/16/24/32.

Below 40rem, wide tables opt into ruled stacked rows: line one carries the identifier (left) and status (right), then the main text, then meta in label size, each row separated by a hairline. Detail lists become a two-column 176px term grid from 40rem.

**The Bars Get Out Of The Way Rule.** The top bar (and the phone bottom bar) hides on scroll down past an 8px threshold and returns on scroll up or when scrolling stops (600ms). Once the page header has scrolled under the bar, the page's primary action condenses into the top bar (desktop and tablet) and the title into the phone top bar.

## Elevation & Depth

One strategy: surfaces lift with soft, navy-tinted shadows that include a 1px ring; dividers inside a surface are hairlines, never shadows. Glass is reserved for the two bars that float over scrolling content (80% canvas or 86% sheet, blur 14px, saturate 1.35), and becomes solid sheet under reduced transparency or without backdrop-filter support. The navy rail has no shadow; its colour is its edge.

### Shadow Vocabulary
- **Raise** (`box-shadow: 0 0 0 1px rgb(19 33 46 / 0.06), 0 1px 2px -1px rgb(19 33 46 / 0.08), 0 2px 6px rgb(19 33 46 / 0.04)`): cards and the segmented thumb. Resting surfaces.
- **Float** (`box-shadow: 0 0 0 1px rgb(19 33 46 / 0.06), 0 2px 6px rgb(19 33 46 / 0.06), 0 12px 28px -12px rgb(19 33 46 / 0.22)`): the top-bar menus (notifications and the account menu), which hover above the page without blocking it.
- **Overlay** (`box-shadow: 0 0 0 1px rgb(19 33 46 / 0.06), 0 24px 64px -16px rgb(8 19 31 / 0.38)`): the tablet drawer and the phone sheet, over a navy scrim at 42%.
- **Bar edge** (`box-shadow: 0 1px 0 hairline`): the top bar gains its bottom hairline only once the page has scrolled.

### Named Rules
**The One Depth Rule.** Shadows are always navy-tinted and always come from the three-step vocabulary. No grey or black drop shadows, no hard offset shadows, no borders standing in for elevation.

**The Glass Only Floats Rule.** Backdrop blur is for bars over scrolling content. Cards, sheets and dialogs are opaque paper.

## Shapes

Gently rounded, consistent corners on a five-step scale: 4px (asset tags, breadcrumb focus), 6px (skeletons), 8px (buttons, inputs, rail links, segmented track, notices), 12px (cards), 16px (the top corners of the phone sheet). Fully round forms are reserved for badges, avatars, status dots, the bottom-bar pill and the sheet handle. Strokes are 1px insets (box-shadow, not border) so they never shift layout.

The recurring silhouette is the asset tag's half-round notch: a die-cut circle bitten out of the label's left edge, outlined so the cut reads cleanly.

## Components

### Buttons
Quiet and solid; they press rather than glow.
- **Shape:** gently rounded (8px), 40px tall (32px for small; at least 44px on coarse pointers).
- **Primary:** Bench Teal with white 14px/500 text, 16px horizontal padding, a teal-tinted 1px drop plus a faint top inner highlight. One per view.
- **Hover / Focus:** hover darkens to Deep Bench Teal over 150ms; press scales to 0.97 over 110ms; focus is the global 2px teal outline at 2px offset.
- **Secondary:** paper sheet with an inset strong hairline; hover moves to canvas with a darker hairline.
- **Ghost:** transparent, ink-soft text; hover fills with the paper well. Used for trailing card actions ("All reviews") that align their label to the card edge.
- **Danger:** status red with white text.
- **Disabled / Loading:** disabled drops to the paper well with disabled ink and no shadow; loading hides the label and spins a centred 16px spinner.
- **Icon button:** 40px square (44px on touch), ink-soft, well on hover, scale 0.94 on press; always carries an aria-label. On navy it uses rail ink and rail raise.

### Chips
- **Badge:** fully round, 22px tall, label type, a 6px leading dot in currentColor on the status's soft ground. Variants ok, warn, bad, info, accent (teal wash), and neutral (paper well).
- **Asset tag:** see the signature component below.

### Cards / Containers
- **Corner Style:** 12px.
- **Background:** paper sheet on the paper canvas.
- **Shadow Strategy:** Raise (see Elevation & Depth).
- **Border:** none; the shadow's 1px ring is the edge. Footers divide with a hairline.
- **Internal Padding:** 20px, 24px from 48rem. Headers hold a title, a faint one-line description and an optional trailing ghost action. Flush bodies host ruled tables and lists edge to edge.

### Inputs / Fields
- **Style:** 40px tall, 8px corners, canvas ground with a 1px Control Line inset stroke; 14px text (16px on coarse pointers to avoid zoom). Icons sit inside at 12px from the left.
- **Focus:** the ground lifts to sheet, the stroke turns Bench Teal and a 3px teal-wash halo appears.
- **Error / Disabled:** errors turn the stroke status red (with a red-soft halo on focus) and show an icon plus a 12px/500 message below; disabled uses the paper well, a hairline stroke and disabled ink.
- **Field:** label above (14px/500 ink), optional marker in faint 400, hint in label size faint ink, 6px gaps.

### Segmented control
Native radios in a paper-well track (3px inset, 8px corners). A paper-sheet thumb with the Raise shadow slides under the checked option (260ms, expo-out), animating its x position and width; options are 32px tall (40px on touch) with optional tabular counts. Without JavaScript the checked option itself takes the sheet and shadow.

### Navigation
- **Rail:** navy, a 64px brand row (mark, "MyFKLab", unit line), labelled groups ("Workspace", "Account") in 12px faint rail ink, 40px links in 14px/500 rail ink-soft with 18px icons. Hover is a single highlight that glides between items (GSAP, 220ms). The current link sits on the Rail Active pill with mint text.
- **Collapsed rail:** 80px; each link becomes a 56px stack of icon over an 11px short label (no hover-only tooltips); group labels become 1px rules; the full label remains the accessible name.
- **Top bar:** glass, sticky, auto-hiding (it stays put while one of its menus is open); breadcrumbs in faint 14px with the current crumb in ink 500. On the right, the notifications button (a warn dot when something needs attention) and the account menu: name, role, University ID, email, the Dark theme switch and Sign out. Both are disclosure menus that close on Escape, an outside press or focus leaving them.
- **Bottom bar (phones):** glass, up to four destinations plus More; 11px labels; the current item's icon sits in a 56 by 30px Mint Soft pill with a teal-800 icon.
- **More sheet / drawer:** native modal dialogs animated with GSAP; sheet links are 48px rows, current on Mint Soft.
- **Page changes:** cross-document View Transitions keep the rail and bars still, cross-fade the content with a 6px rise, and let the current-item pill travel from the old item to the new one.

### Asset Tag (signature)
A die-cut equipment label for equipment codes and university IDs. A paper-well chip, 22px tall (28px large), 4px corners, with a 1px outline at 24% ink and a half-round notch (6px radius, 8px large) cut into the left edge by a mask, so the surface beneath shows through; a second clipped ring draws the notch's own edge. Text is Geist Mono 12px/500, +0.01em, tabular with a slashed zero, in ink. Use it for identifiers only, never for statuses or categories.

### Avatar
One component for every person shown (`x-ui.avatar`), so the profile header, account menu, dashboards and user pages read as one product.
- **Shape and crop:** a full circle; the photo fills it with `object-fit: cover` (centre crop, never stretched).
- **Sizes:** 24px inline with text in tables and ranked lists, 32px in the top bar and list rows, 40px in the account menu header and identity cards, 56px on a person's page. The My Profile header is the one large avatar: 88px on phones, 128px from 48rem, 152px from 64rem, mounted on a 4px paper-sheet ring with a 1px strong hairline and a soft drop shadow, like a print pinned in a logbook.
- **Initials fallback:** up to two initials in 600 weight, Mint Selection on the Navy Slate ground. They sit under the photo, so they show while it loads, when there is no photo, and when the photo fails to load (a failed image is hidden).
- **Photos:** shown only through the protected photo route, and only to the owner, Lab Technical Staff and System Administrators. Deleted accounts, and viewers who may not see a photo, get initials. A 1px strong-hairline inner ring keeps a pale photo from dissolving into the paper in either theme.
- **Accessibility:** decorative (hidden from assistive technology) when the name is written next to it; given an accessible name ("Photo of …") when it stands alone.

### Role dashboards
One product, three compositions with their own surface treatment. Colour, type and components stay shared; what changes is what leads, how dense it is, and the surface it sits on.
- **System Administrator, a command centre:** a navy command band (`.surface-navy`, the rail's navy with the dark token set scoped to it, so buttons, badges and meters render as on dark) holds the Newsreader title, the pending sentence with the oldest wait, the primary actions (Review pending accounts, Add user) and the full-width status bar with each status's count printed large beside its dot. Below, an 8/4 split: the decision queue (the only card) and a ruled decision log on the canvas; beside them, spanning both, a shortcuts list and "Accounts by role", where each role's bar is that role's own accounts split by status (segments at least 4px) and its share of all accounts is printed beside its total. On phones the order is queue, shortcuts, roles, log. In the dark theme the band steps above the cards (#16293b) with a mint-tinted edge.
- **Lab Technical Staff, an operational workspace:** under the page header, one workload readout strip (waiting for review, waited over 3 days in warn, equipment available now with its meter, verifications decided), ruled into cells, never separate tiles. The review queue leads an 8/4 split; each row gives the name and University ID, then the programme on its own line (never cut off), and a wait bar that fills towards the 3-day mark (warn once past it, with the warn badge and "over 3 days" in text) above the submitted time. Latest registrations follow as a ruled ledger with the QR tag first. The equipment panel sits on a tinted well instead of a card: an SVG availability donut (each arc is its exact share, the available share in the centre, the legend printing every count and percentage), an SVG "Equipment by lab" bar chart scaled to the largest lab with each count printed, then registrations by staff member. Both charts take their colours from the theme tokens and carry their figures in an accessible title.
- **Student, a personal workspace:** a mint-washed welcome (`accent-soft`, 16px corners): the avatar, "Welcome back, {given name}." in Newsreader (the name before a patronymic such as bin, binti, a/l or a/p; otherwise the full name, never only the first word), the full name and year, University ID and account status, and My profile. Then the borrowing panel: a Newsreader statement that answers "can I borrow?", one sentence, remarks on the bad-soft ground when not approved, and the three steps drawn as a journey (a vertical list on phones, a row from 40rem) (numbered nodes, done in accent with a check, current in warn, stopped in bad with a cross, connectors filled as steps complete), then the one next action. Earlier submissions read as a timeline; "About you" pairs studies with contact details and says what is missing. No tables, bars or counts on this page.
- **Shared rules:** no invented figures; every number comes from current records and is printed, not only drawn. No eyebrows above headings. Phones keep each page's order: the band or readout, then the queue, then the rest.

### Equipment label
A printable 70 × 30 mm label: the QR code (26 mm, error correction M, four-module quiet zone) on the left; "MyFKLab · Faculty of Computing", the item name, the reference in Geist Mono and the lab on the right. Always black on white with a light cut line, whatever the theme. In print only the label remains; on screen it sits on the paper well beside print guidance and the address it encodes.

### Supporting patterns
- **Page header:** title (Title Large to Headline to Display by breakpoint), optional description in ink-soft up to 62ch, actions right. No eyebrow above the title.
- **Tables:** label-size faint headers, hairline-ruled rows, 45% paper-well hover, muted and right-aligned cell modifiers.
- **Empty state:** centred 44px round well icon, a title, up to 42ch of text that says what is missing and what to do, then an action.
- **Notice:** info-soft ground, info ink, 8px corners, leading icon. Used for messages that belong to the page (a blocked action, an item warning), in info, ok and bad tones. Page-level errors take focus on load.
- **Toast:** a flash message after an action, bottom right from 48rem (24rem wide), full width above the phone bottom bar below it. Sheet surface, `shadow-float`, 12px corners, the status colour only on the leading icon, ink text, and a 32px dismiss button whose touch target extends to 44px. Success 4.5s, info 5s, warning 7s, error 8s (assertive), or until dismissed; the countdown pauses on hover, focus and hidden tabs. Up to three at once, errors first. Enters with a 0.5rem rise and fade, leaves faster; reduced motion fades only. On sign-in pages the same toast uses the dark sign-in palette.
- **Confirmation dialog:** a centred modal for destructive actions only: Newsreader question as the title, one sentence on the consequence, Cancel (secondary, focused first) and the action (danger) right-aligned; stacked full width under 30rem with the action on top. 16px corners, `shadow-overlay`, a navy 45% backdrop.
- **Sending:** the pressed button keeps its width and shows the spinner; other buttons in the form read as disabled until the next page.
- **Skeleton:** paper-well blocks with a slow (1.6s) light sweep; static under reduced motion.
- **Meter:** an 8px rounded track in `meter-track` with a `meter` fill and `role="meter"` (for example "31 of 37 available"); the figure is printed beside it, never only in the bar. Ranked comparisons use 4px `meter-neutral` bars on the well, largest first.

### Motion
Durations are press 110ms, fast 150ms, base 220ms and overlay 300ms, on the ease-out curve cubic-bezier(0.16, 1, 0.3, 1) (GSAP expo.out). GSAP drives the rail collapse, the rail's glide hover, overlay enter and exit, the segmented thumb, and one short staggered entrance of the first content blocks on a fresh load. Reduced motion pins both bars in place, removes press scaling, entrances and view transitions, and makes state changes instant.

## Do's and Don'ts

### Do:
- **Do** keep teal (teal-ink, focus teal-focus) for actions, links and focus only, and keep one primary button per view.
- **Do** mark selection and the current location with mint: mint text on the Rail Active pill in the rail, the Mint Soft pill on paper.
- **Do** render equipment codes and university IDs as asset tags, and nothing else.
- **Do** show status as a dot plus words on its soft ground (ok, warn, bad, info).
- **Do** use sentence case for every label, button, heading and navigation item.
- **Do** lift surfaces only with the Raise, Float and Overlay shadows, and divide inside them with hairlines.
- **Do** use tabular figures for counts, dates and identifiers.
- **Do** give every interactive part hover, focus-visible, active and disabled states, with targets of at least 44px on coarse pointers.
- **Do** honour reduced motion (bars pinned, no movement) and reduced transparency (solid bars).
- **Do** keep the navy rail on screen and still during page changes; only the content area transitions.

### Don't:
- **Don't** build the grey admin template: a white sidebar, a grid of coloured-icon cards, or KPI tiles leading the page.
- **Don't** put an eyebrow or kicker above page or card titles; the heading speaks for itself.
- **Don't** use teal for headings, icon decoration or panel backgrounds.
- **Don't** use grey or black drop shadows, hard offset shadows, or borders in place of the shadow vocabulary.
- **Don't** apply glass to cards, sheets or dialogs; it belongs only to the floating bars.
- **Don't** add a fourth typeface or a system display face. Newsreader is for page and card titles only; Geist Mono is for identifiers only; everything else is Geist.
- **Don't** use colour alone to carry a status.
- **Don't** hide navigation labels behind hover-only tooltips; the collapsed rail keeps short visible labels.
- **Don't** animate layout properties beyond the two bounded, measured cases (the rail collapse width and the segmented thumb width).

## Student experience direction (Concept D)

**Status:** approved by the product owner as the primary visual direction for the authenticated Student experience. **Prototype only.** The prototype and the earlier Concepts A, B and C are archived outside this repository by the project leader; ask them for access. It uses frontend mock data shaped to the frozen schema, and it has no routes, Blade views, models or database access.

**Creative North Star: "The Night Lab Drafting Table".** Concept D combines Concept A's visual identity (dark, cinematic, editorial type, real photography), Concept B's spatial interaction (a faculty map and a zoomable, pannable seat plan with a minimap) and Concept C's workflow (one continuous booking studio). These are not three layouts placed side by side. One language runs through all of it: night-time lab photography, with every plan and map drawn as luminous mint linework on a deep drafting ground. Availability is light: the more seats are free, the more a room or seat glows.

### Student colors
Dark-first. In the prototype, these tokens are custom properties on the `.d` root class.

| Role | Token | Value | Contrast |
|---|---|---|---|
| Night ground | `--bg` | `#07131a` | – |
| Raised ground (reduced transparency) | `--bg-2` | `#0b1a22` | – |
| Drafting ground (maps and plans) | `--draft` | `#0a1c25` | – |
| Surface / raised surface | `--surface`, `--surface-2` | white at 3.5% / 6% | – |
| Hairline / strong hairline | `--line`, `--line-2` | white at 8% / 14% | – |
| Primary text | `--text` | `#e8f0f2` | 16.27:1 on ground |
| Secondary text | `--soft` | `#a8bcc4` | 9.54:1 |
| Tertiary text, hints | `--faint` | `#839aa3` | 6.37:1 (5.90:1 on drafting ground) |
| Light / action / here | `--mint` | `#9fe0c9` | 12.51:1 |
| Hover on mint | `--mint-2` | `#c4eedd` | – |
| Text on mint | `--ink-on-mint` | `#06212a` | 11.11:1 on mint |
| Low availability | `--amber` | `#f0c27a` | 11.37:1 |
| Closed, out of service | `--coral` | `#f09a86` | 8.66:1 |

**The Light Means Room Rule.** Mint glow encodes free capacity: map rooms use `--free` (the free-seat ratio) to scale both fill and glow; free seats glow; the chosen seat is solid mint. Amber marks low availability and coral marks closed or out of service, always alongside words ("8 free", "Under maintenance"), never colour alone.

**The One Voice Rule.** Mint is the single accent: primary buttons, the current step, selection and free capacity. No second accent colour.

### Student typography (Logbook)
Chosen from three rendered directions, using the `fonts` and `better-typography` skills.

- **Display and headings:** Newsreader (variable, optical sizing left on `auto`), weights 460–520, tracking −0.02em at 24px and up, line-height 1 to 1.15. The italic carries the mint emphasis line ("Pick a lab. *Pick your seat.*", "You’re *booked.*").
- **Interface and body:** Geist, 16px body at 1.5, 14px and 13px for meta, never below weight 400 under 18px.
- **Identifiers:** Geist Mono with `tabular-nums slashed-zero` for room codes (B2-14), seat IDs (A08), references and university IDs, so 0 and O never collide.
- **Scale:** display `clamp(3rem, 7vw, 6.5rem)`; display-md `clamp(2.5rem, 5.4vw, 4.75rem)`; title `clamp(2rem, 3.4vw, 2.75rem)`; section heading and card name 1.5rem; lead `clamp(1.0625rem, 1.4vw, 1.1875rem)` capped at 36rem (about 60 characters).
- **Fallbacks:** Newsreader → Charter, Bitstream Charter, Georgia, serif; Geist → system-ui, Helvetica Neue, sans-serif; Geist Mono → ui-monospace, SF Mono, monospace.
- **Rules held:** unitless line-heights, em tracking, tabular figures on every changing number, typographic punctuation (– … ’), 16px inputs on phones, font smoothing set once on the root, `-webkit-text-size-adjust: 100%`.
- **Sourcing:** self-hosted WOFF2 subsets in `public/fonts/`, with licences in `public/fonts/LICENSES.txt` (Newsreader, Geist and Geist Mono are under the SIL Open Font License). No new npm dependency.

### Student layout and navigation
- **Shell:** a glass rail (15.5rem, collapsing to 5.25rem with persisted state) from 48rem; an icon rail on tablets; a glass bottom bar on phones (Labs, Reservations, Account sheet). In the booking flow the bottom bar gives way to a flow bar with a Continue action.
- **Top bar:** transparent over photography and glass once scrolled. It hides on scroll down, returns on scroll up (measured at 11–28ms), returns 850ms after scrolling stops, stays visible near the top and while it holds focus, and is pinned under reduced motion.
- **Explore:** a full-bleed photo opening section with parallax; search, type chips and an Open now toggle filter both the **faculty map** and the **photo list**, which sit side by side from 64rem (map sticky). Hovering or focusing a card lights its room and switches the floor. Below 64rem a List/Map switch shows one at a time; on phones the map scrolls sideways at a readable scale (it opens on the selected floor's labs) and is followed by a room key (code, name and live availability).
- **Lab details:** the card photo morphs into a full-bleed lab photo (view transition `lab-hero`); then a drafting-table room plan and the facts and software.
- **Booking studio:** one page for Time, Seat and Review. The panel changes while the plan stays in place. Choosing a time makes the free seats ripple into view. From 64rem the plan is sticky beside the panel; below 64rem it follows the panel, and moves above it in the Seat step.
- **Seat plan:** zoom (buttons, Ctrl and wheel, pinch), pan (drag) and a minimap. On phones the Seat step opens zoomed to 2× on the chosen or first free seat (labels render at 14px). Below 64rem a **free-seat picker** lists every free seat by row as 44px mono chips; choosing one selects it and pans the plan to it.
- **Confirmation:** a ticket with the photo, a large mono seat ID, the details and the reference revealed character by character.

### Student components and interaction rules
- **Radio groups are one tab stop:** day, time, lab type, floor, List/Map and the seat picker follow the WAI-ARIA radio pattern: arrows move and select, Home and End jump, disabled options (closed days, the Friday prayer block) are skipped.
- **The seat plan is one tab stop:** arrow keys move spatially to the nearest free seat in that direction, Enter chooses, and a focused seat outside the zoomed view pans into view.
- **Buttons:** fully round, 48px (56px large), mint primary with ink-on-mint text; ghost buttons use the strong hairline. Press scales to 0.97.
- **Cards:** rounded 1.25rem, surface fill with a hairline inset; hover adds a mint hairline and lifts the photo by a 5% scale.
- **Focus:** a 2px mint outline at a 3px offset everywhere.
- **Depth:** surfaces are tonal (white at 3.5% / 6%) with hairline insets; glass is only for the rail, top bar, bottom bar, flow bar and zoom controls; glow is reserved for availability and selection.

### Student motion
GSAP drives entrances (one short stagger), scroll reveals, hero parallax, the map's zoom into a room, the studio panel swap, the seat ripple and pop, the plan wall draw-in and the confirmation sequence. View Transitions handle the card-to-hero photo morph and the page cross-fade. Entrance animations start when the DOM swaps, so content enters once. Under reduced motion there are no view transitions, entrances, parallax or ripples, zoom changes apply instantly and the bars never hide; under reduced transparency the glass becomes solid.

### Verified (prototype)
Keyboard-only booking end to end; a focus ring on every focused element; reduced motion; auto-hide timing; no horizontal overflow from 320px to 1920px; Better Typography checks (three families, no light weights under 18px, 16px inputs, measure within range); production build. Not yet verified with a screen reader on a real device, or on physical iOS and Android hardware.

## Open items

- **Student direction integration.** Concept D is approved as a direction and is still a prototype. Its type pairing is already in the workspace; integrating its reservation experience into the Laravel application needs the product owner's final approval and the Module 2 owner's agreement. It must not change the frozen database schema.
- **Logbook ruled rows.** The finish review asked for a "logbook" device for ruled rows (lists and tables reading as ruled logbook lines). It is awaiting the product owner's decision and is not part of the system yet; current tables use plain hairline rules.
