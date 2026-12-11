# VELLUM — design notes

The assignment requires every team to have a *unique* user interface. This file
records the design decisions so they can be repeated in the project report and
defended in the viva.

## 1. Concept — "the stationery desk"

Most bio-data builders look like a Bootstrap dashboard: blue, flat, obviously a
template. Vellum deliberately borrows from **letterpress stationery** instead:
warm paper, an ink-and-terracotta palette, a serif display face, ruled index
cards, wax-seal motifs and rubber-stamp badges. The interface reads as a desk on
which a paper record is being prepared — which is exactly what the application
does.

## 2. Colour tokens

| Token | Value | Use |
|---|---|---|
| `--paper` | `#F6F1E6` | page background (warm ivory) |
| `--card` | `#FFFDF8` | cards, inputs, sheets |
| `--ink` | `#182430` | primary text (blue-black, not pure black) |
| `--ink-2` | `#41525E` | secondary text |
| `--ink-3` | `#7C8A94` | labels, metadata |
| `--terra` | `#BC5A31` | primary action, accent, active step |
| `--sage` | `#7C9070` → used as `#5F7F63` | success, completed step, PDF button |
| `--gold` | `#C08A2E` | warnings, meter ticks |
| `--rule` | `#DED2BC` | hairline borders and dashed dividers |

Terracotta is the signature colour: it appears on the seal, the active step, the
card's top rule, headings inside the bio-data sheet, and the primary button. It is
never used for body text, which keeps contrast comfortable.

## 3. Typography

| Role | Family | Notes |
|---|---|---|
| Display / headings | **Fraunces** (fallback Georgia) | editorial serif with an italic that is used for the hero's accent word |
| Body | **Inter** (fallback system sans) | legible at 13–15 px |
| Labels, numbers, steps | **JetBrains Mono** (fallback ui-monospace) | small caps-style, letter-spaced 0.12–0.24 em, gives the "form / file" feel |

The **user's bio-data** uses its own three families — Times, Helvetica, Courier —
because those are the only families guaranteed inside every PDF reader. That is a
deliberate constraint, not an oversight: it is what makes the exported PDF match
the preview exactly.

## 4. Component vocabulary

* **Masthead** — round wax seal + wordmark, plus live metadata (record count,
  last entry) so the header is functional rather than decorative.
* **Ticket / step tracker** — four perforated steps (Details → Style → Preview →
  Export). Completed steps turn sage with a tick; the active step is terracotta.
  This is the application's spine and maps one-to-one onto the rubric.
* **Ruled card** — every panel is a cream card with a 3 px terracotta-to-gold top
  rule, hairline border and a soft paper shadow.
* **Index-card rows** — repeatable education/skill/project entries are dashed
  cards with a `#1` index and a Remove action.
* **Stamp** — rotated dashed badge for state ("SAVED", "PRIVATE BY DEFAULT").
* **Meter** — ten ticks rather than a progress bar, echoing a ruled measure.
* **Desk & sheet** — previews sit on a striped desk surface with a white sheet
  that has a paper shadow, so the document is clearly a document.
* **Swatch row** — colour choice is offered both as a native picker and as
  preset circles; the hex value is shown in mono.

## 5. Layout

* Max width 1180 px, generous gutters; two-column working pages (controls left,
  live result right, the right column sticky).
* Single-column collapse below 940 px.
* Auth pages use an asymmetric split: form left, an "argument" panel right.

## 6. The three bio-data templates

| Template | Structure | Best for |
|---|---|---|
| **Classic Letterhead** | Centred name, photo above, accent rule, full-width ruled sections | conservative interviews, government applications |
| **Modern Band** | Coloured side band containing photo, name, contact and skills; content in the right column | design/tech roles, LinkedIn-style |
| **Compact Grid** | Header band + two balanced columns, pagination-aware | dense CVs that must fit one A4 page |

The same three templates are rendered by the HTML renderer **and** the PDF engine,
so switching a template changes both outputs identically.

## 7. Accessibility & robustness notes

* Every input has a visible `<label>`; error text is announced through
  `.err-msg` blocks tied to the field.
* Focus states use a 3 px translucent terracotta ring, not colour alone.
* Colour contrast: ink on paper ≈ 13:1, terracotta on white ≈ 4.9:1 for large text.
* The interface degrades cleanly without Google Fonts (serif/sans fallbacks) and
  without JavaScript (server-side validation still works).
* Print stylesheet strips all chrome so `preview.php?print=1` prints only the sheet.
