# Bilingual SEO Head Audit — 2026-11-30

## Scope

Raw `<head>` audit of 45 representative routes: 23 English templates on `demo1.lisungroup.com` and 22 Chinese templates on `demo.lisungroup.cn`. Production counterparts were used as the value baseline where the route exists.

Checked: document title, meta description, meta keywords, robots, canonical, prev/next, Open Graph, Twitter Card and JSON-LD.

## Corrections

- Restored authored `keywords` output on product detail, product/news/standard/application taxonomies, all five archives, About, Catalog, Privacy, Sitemap and Tag templates.
- Restored the production product-taxonomy title contract; removed the extra `LISUN Products` prefix.
- Removed the extra product-number prefix from the English product-detail title.
- Restored archive keyword suffixes such as `Products - LISUN` and taxonomy title suffixes.
- Restored Chinese homepage keywords and production title punctuation.
- Restored Chinese taxonomy title/description/keywords behavior from the legacy Chinese templates.
- Suppressed the duplicate Rank Math meta-description on Chinese pages while keeping Open Graph/Twitter output.
- Added `NewsArticle` for News details and `TechArticle` for Cases, Applications and Standards details; Product/Video/FAQ and archive ItemList schema remain intact.
- Restored the production archive-head contracts: English uses `title → keywords → description`, Chinese uses `title → description → keywords`; the shared viewport matches production and Chinese archive pages use `lang="zh-cmn-Hans"`.

## Structural classification

- Deliberate theme differences remain on redesigned archives: the test theme splits the legacy monolithic stylesheet into shared/detail/archive assets and adds custom JSON-LD. Removing those nodes merely to match the production node count would break the approved redesign or remove structured data.
- Environment/plugin differences remain: WordPress, Rank Math and WPForms versions/configuration add core/plugin assets and metadata. Test `noindex` causes Rank Math to omit canonical and pagination links.
- Production itself has defects which were not copied: the Chinese Applications archive emits invalid `<title1>` markup, and several production routes have incomplete canonical/robots output. Production was treated as read-only.
- The Chinese standard-taxonomy audit path returns a genuine 404 on both sites and is recorded as an invalid representative route rather than a template failure.

## 2023 theme source alignment

The English title/description/keywords source logic was additionally checked against `20231217TB修复老表单和WEBP最后版本_CnsFh.tar.gz` and aligned as follows:

- Product taxonomy: ACF term `title` first, falling back to `wp_title`; description and keywords are the raw ACF term values with no appended archive title.
- Application and Standard taxonomies: ACF term title first, fallback to `wp_title`, then site name; description and keywords remain raw ACF values.
- News taxonomy: ACF term title first; the historical concatenation behavior for description/keywords is retained exactly.
- English Products, Applications, Standards, Cases and News archives retain their 2023 fixed copy and punctuation, without later-added title suffixes in description/keywords.
- English homepage and all detail/static templates retain their 2023 ACF field sources. The Chinese site keeps its established Chinese-theme behavior rather than inheriting English fixed archive copy.

## Final verification

- 45/45 routes fetched successfully; no audit errors.
- 45/45 have exactly one `<title>` and exactly one meta description; no duplicate title or description remains.
- All valid content templates have keywords. The only routes without keywords are the same exceptional/non-content routes as production: English Thank-you/Search/404 and Chinese Search/404. The sampled Chinese standard taxonomy URL is a real 404 and is not counted as a content-template failure.
- 45/45 retain Open Graph, Twitter Card and JSON-LD output.
- Both test sites intentionally remain `nofollow, noindex` on all sampled routes. Consequently Rank Math suppresses canonical and pagination prev/next on the test environments. This staging indexing policy was not changed; it must be switched only as part of an explicitly approved production launch/configuration action.
- No production environment was modified.
