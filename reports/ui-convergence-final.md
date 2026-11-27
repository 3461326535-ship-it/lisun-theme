# LISUN bilingual multi-device UI convergence report

## Scope and safety

- Source baseline: clean `master` at `565e93a004260c51d68491046c39dd4072af03cc`.
- PR #2 head reviewed: `1298aa8ed8d80ec281c5ec2dbf6d448a076454c5`.
- Convergence branch: `ui-convergence`, built from `master` rather than resetting either test deployment.
- Production sites were read-only references and were not modified.
- Related products are intentionally rendered below the detail tabs; they were never classified as missing.

## Frozen deployment evidence

- Snapshot root: `D:\20261126-lisuntheme-snapshots\20261126-1705`.
- English pre-change snapshot: 329 files, 5,907,633 bytes.
- Chinese pre-change archive: `lisun-cn-20261126-1705.tar.gz`, 23,578,845 bytes, SHA-256 `7f94861e5ccd8b9fa0215ea9b5bb475c07b0bf7d89b574b0c5c9af78c10ee321`.
- Chinese extracted snapshot: 1,097 files, 28,883,972 bytes.
- Baseline classifications and exact server-only patch are recorded in the other files under `reports/`.

## Decisions taken from PR #2

Retained:

- 13px detail-table type and production-aligned table box model.
- Archive intro/card/pagination rhythm fixes.
- Detail H1 contract: 20px, 400, 22px line-height, centered, `#0088cc` family color.
- Shared WPForms/captcha/tab component layer after live validation.
- 768–970px stacked detail layout; 971px restores two columns.
- Mobile product-table scaling and sitemap typography fallbacks.

Rejected or not imported:

- Dead 45px search rules overridden by the final 38px component contract.
- Server-only 38px narrow-detail captcha wrapper variant; the aligned 34px narrow-row design is retained.
- Unverified server-only edits and wholesale deployment state replacement.

The detailed retain/reject/test rationale is in `reports/pr2-change-decisions.md`.

## Typography and component contracts

The audit records all eight required properties: font-family, font-size, font-weight, line-height, letter-spacing, color, text-align and text-transform.

- Detail body copy: 13px baseline.
- Detail tables: 13px baseline; product tables scale to 12px only on narrow mobile.
- Shared tabs: 14px/700 desktop and tablet; 11px mobile, with one box model across supported detail templates.
- General WPForms inputs: 38px high, 14px type.
- Narrow sidebar captcha/submit row: 34px high to keep equation, input and submit on one aligned row.
- General/wide captcha controls remain 38px high; this is a documented container-size variant, not an accidental page divergence.
- Detail titles for application, standard, case and news templates share the same 20px/400/22px centered contract.

One-pixel geometry deltas are informational and are not treated as failures.

## Audit coverage and results

Primary viewports: 1280×900, 768×1024 and 390×844. Supplemental boundary audit: 970×1100 and 971×1100.

Baseline comparison:

- English: 138 records (test + production), zero navigation/probe failures.
- Chinese: 132 records (test + production), zero navigation/probe failures.

Post-deployment regression:

- English test: 69/69 page/viewport records, zero navigation/probe failures.
- Chinese test: 66/66 page/viewport records, zero navigation/probe failures.
- Detail breakpoint boundary: 20/20 records passed; 970px stacked and 971px two-column.
- Focused English/Chinese archive overlap recheck: 24 records. All visible-glyph overlaps are zero; earlier archive-card/news findings came from text glyphs hidden by CSS line-clamp.
- Product/contact residual recheck: product detail has no visible overlap at any primary viewport. English contact email containment was corrected and then passed all three primary viewports with zero page overflow, off-viewport text, clipping, escaping children, visible overlap or broken images.
- Across final checks there is no page-level horizontal overflow, off-viewport text outside intentional horizontal scrollers, broken image, or confirmed visible text overlap on the audited routes.
- Reviewer follow-up (2026-11-27): unchanged product detail forms now match production at PC and 440px: nested captcha structure, 80×30px captcha/Submit controls, 105px message field, 18px before the captcha and about 19px after it. Archive/detail variants remain context-specific rather than being forced into one geometry.
- Application and standard details now restore the legacy per-module product flow: products selected for the main or an additional content module render directly after that module's copy. The Products tab remains, the sidebar contains no injected product cards, and mobile follows product detail with the image/form sidebar before the article. Bilingual checks covered both page types at 1280×900, 768×1024 and 440×956.
- The final post-polish full regression repeated all primary routes: English 69/69 and Chinese 66/66 with zero navigation/probe failures.
- Final frozen-template regression (2026-11-27): English Contact matches production at 400px and 768px for field geometry, captcha, Submit, address metadata and zero page overflow (the only measured width delta is subpixel rounding: 342px vs 342.3px). Product detail matches production form typography and mobile captcha/Submit geometry; the remaining 0.3px captcha-height difference is browser fractional rounding. Redesigned case/news/application/standard mobile tabs are restored to 14px/normal line-height with zero page overflow. Chinese product/contact/application/standard mobile checks also report zero overflow; application/standard retain sidebar-before-article order.
- Final typography pass: Contact Submit is intentionally kept beside the captcha at 400/440px (rather than inheriting the production site's dropped second row). The bilingual product-detail font probes compare tab, Review author/body, form input/equation/Submit and specification-table cells at 1280×900, 768×1024 and 400×876; every sampled font-family, size, weight, line-height and letter-spacing now matches production, with zero page overflow. The English Review card also restores production 24px card spacing and 60px/50px avatar geometry. Redesigned case/news/application/standard tabs remain the approved legacy 14px scale at all three viewports.

The registered `application` taxonomy currently has no terms on the test WordPress database, so `taxonomy-application.php` has no publishable representative URL; the matrix records this as N/A rather than silently auditing a 404 page.

## Deployment verification

- Initial convergence package contained 27 changed production files, SHA-256 `8E78D3CFBDC1FB841765AA11451273EEE87B61CE68BB1C739FE8D142EFF7B0A8`.
- A final English contact containment change added `css/en-contact.css` and `page-contact.php`; the subsequent shared captcha component brings the final deployment manifest to 30 files.
- Chinese test: initial 27 files matched local SHA-256 values; the two final contact files were installed from a SHA-256-verified package.
- English test: all initial 27 files were staged, retrieved and hash-verified; both final contact files were also staged, installed and retrieved for verification.
- No production environment was written.

## Review notes

- Audit tooling rejects silent WordPress 404 templates and navigation mismatches.
- Lazy images are warmed before measurement and scroll position is reset.
- Glyph overlap is measured from visible text rectangles, excluding line-clamp/overflow-hidden text and intentional horizontal scrollers.
- Generated JSONL/CSV output remains outside Git; source, matrices, decisions, manifests and human-readable reports are versioned.
