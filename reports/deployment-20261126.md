# UI convergence test-site deployment

## Package

- Source branch: `ui-convergence`
- Baseline: `master` `565e93a004260c51d68491046c39dd4072af03cc`
- Final production file manifest: `reports/deployment-files.txt` (30 files)
- Initial 27-file package: `D:\20261126-lisuntheme-snapshots\20261126-1705\ui-convergence-deploy.tar`
- Initial package SHA-256: `8E78D3CFBDC1FB841765AA11451273EEE87B61CE68BB1C739FE8D142EFF7B0A8`
- Final contact containment follow-up: `css/en-contact.css` and `page-contact.php`, packaged separately with SHA-256 `7885910D5BCAB92596AC6DCBB2234B346A0D90DB70BBDEC9B9C2BF71D5C81AC2`.
- Reviewer follow-up added `css/captcha-row-convergence.css`: archive/detail variants are consistent within their page family, while unchanged product detail is explicitly restored to production geometry (80×30px captcha/Submit, 105px message, 18px/19px surrounding rhythm). Both test sites received and verified the file.
- Final application/standard follow-up restored the legacy per-content-module product cards: each main/additional article module renders its own selected products immediately after its copy; the Products tab remains available and no product cards are injected into the sidebar. English deployment was retrieved/hash-verified; the Chinese SHA-256-verified package was installed successfully.

## Chinese test site

- Target: `demo.lisungroup.cn`
- Theme directory: `/www/wwwroot/demo.lisungroup.cn/wp-content/themes/lisun`
- Deployment method: SHA-256 verified tar package, extract only the 27 manifest files.
- Existing full pre-deployment snapshot remains at `D:\20261126-lisuntheme-snapshots\20261126-1705\chinese-current`.
- Post-deployment verification: all initial 27 remote file SHA-256 values match the branch working tree; the two final contact files were installed from the separately SHA-256-verified package.
- Regression audit: 66/66 routes/viewports collected successfully with zero navigation or probe failures. No page overflow, off-viewport text, clipping, escaping children, or broken images was detected. Apparent archive-card/news overlaps were traced to glyph rectangles from text hidden by line-clamp; the probe now clips those glyphs before overlap classification and a focused recheck is recorded separately.

## English test site

- Target: `demo1.lisungroup.com`
- Pre-deployment snapshot is complete at `D:\20261126-lisuntheme-snapshots\20261126-1705\english-current`.
- Deployment method: FTP uploads were staged and SHA-256 checked before per-file rename.
- The first pass stopped safely when it encountered a branch file absent on the server; the uploader was corrected to handle new files, then all 27 files were restaged, installed, and retrieved for SHA-256 verification.
- Post-deployment result: `FILES=27 VERIFIED=27`; the two final contact files were subsequently staged, installed, retrieved and verified (`FILES=2 VERIFIED=2`).
- Full regression audit: 69/69 records with zero navigation or probe failures. Focused visible-glyph and contact containment checks are summarized in `reports/ui-convergence-final.md`.
