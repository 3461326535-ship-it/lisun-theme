# Detail sidebar convergence — 2026-12-01

## Scope

Use Product detail as the geometry reference for the other four detail families:
Applications, Standards, Cases and News. Apply only at two-column breakpoints
(`min-width: 768px`); keep existing mobile stacking intact.

## Implementation

- Added `css/detail-sidebar-convergence.css`.
- Enqueued it only on singular Applications, Standards, Cases and News pages.
- Matched the Product detail container (`max-width: 1320px`, `20px` side padding).
- Matched the Product detail sidebar contracts:
  - wide desktop: `30%`, clamped to `256–336px`;
  - 1024–1440: `24%`, clamped to `220–280px`;
  - 768–1023: fixed `240px` rail.
- Main article remains flexible (`flex: 1`, `min-width: 0`) and therefore absorbs
  the width transferred to the sidebar.
- No mobile rules were changed.

## Live verification

Test sites:

- English: `https://demo1.lisungroup.com`
- Chinese: `https://demo.lisungroup.cn`

Pages per language: Product reference plus Applications, Standards, Cases and
News detail. Viewports: 1920×1080, 1280×900, 1024×900, 900×1000, 768×1024 and
400×844 (30 renders per language, 60 total).

### English computed sidebar width

| Viewport | Product | Applications | Standards | Cases | News |
|---|---:|---:|---:|---:|---:|
| 1920 | 336 | 336 | 336 | 336 | 336 |
| 1280 | 280 | 280 | 280 | 280 | 280 |
| 1024 | 232.5 | 232.5 | 232.5 | 232.5 | 232.5 |
| 900 | 240 | 240 | 240 | 240 | 240 |
| 768 | 240 | 240 | 240 | 240 | 240 |

### Chinese computed sidebar width

The Chinese test site produced the same width matrix as English at every
viewport above.

### Additional assertions

- Horizontal document overflow: `0px` in all 60 renders.
- At 1920 and 1280 all four target detail families render SNS buttons on one row.
- At narrower tablet widths the target families follow the Product detail rail
  width and responsive wrapping constraints.
- At 400px the existing single-column layout remains active.
- `php -l functions.php`: pass.
- `git diff --check`: pass.
- FTP/SSH deployed-file SHA-256 matched local files.

## Delivery

- Commit: `3434b90 Align detail sidebars with product layout`
- Branch: `ui-convergence`
- Pull request: #3
