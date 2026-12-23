# Bếp Sớm typography and homepage slogan

Owner direction: replace typography across the website with a more distinctive serif-heading/sans-body system, using the supplied bakery heading reference, and improve the homepage slogan.

The hero now reads “Đánh thức vị giác.” on two intentional phrase lines: normal forest-green “Đánh thức” and larger italic terracotta “vị giác.”. Supporting copy is shorter. Logo artwork, palette, photography, menu data and shopping/authentication logic remain unchanged.

## Font roles

- Noto Serif Display, weight 500: storefront headings, page titles, product names, and management page titles. The hero has a true italic companion.
- Be Vietnam Pro, weights 400/500/600/700: reading text, navigation, forms, buttons, prices and dense management data. Prices/quantities request tabular figures.
- The approved stacked logo remains SVG artwork. Transactional emails retain their independent email-safe typography; this change applies to the website.

Definitions: public/css/font.css. Shared final overrides: public/css/typography.css, loaded last in storefront and management layouts. Both stylesheets have versioned references. Tailwind's source font token now agrees with the body font. The Vite build passed.

## Font assets and delivery

Six local WOFF2 files total 484,320 bytes; only used faces are requested, with font-display: swap. Original sources are the official Google Fonts repository: https://github.com/google/fonts/tree/main/ofl/bevietnampro and https://github.com/google/fonts/tree/main/ofl/notoserifdisplay. The original OFL notices, source filenames, checksums, sizes and retained-character checks are recorded in public/fonts/bep-som/.

The first API-generated subsets omitted several decomposed Vietnamese combining marks and caused mixed fallback glyphs. Final fonts were built from the complete official TTF sources, retaining Latin, Vietnamese, combining marks, punctuation/currency and layout features. Noto's width axis is pinned to its normal width, while its weight axis remains variable. No glyph shapes were redrawn. Build steps: work/fetch-bep-som-fonts.ps1 and work/build-bep-som-fonts.py (fontTools and Brotli). Source TTFs are under work/font-sources/; runtime assets are under public/fonts/bep-som/.

## Verification

work/review-typography.cjs passed 60 page/viewport checks across home, catalog, detail, login, registration, about, contact, news, plus unsaved cart/admin-product fixtures at 1440, 1280, 1024, 768, 390 and 320px. Checked actual body/heading families, header overlap, horizontal overflow, hero fit and the photo viewer. All requested fonts came from local assets. No JavaScript errors.

Chrome's rendered-glyph report verified the four body weights and both display styles using uppercase/lowercase Vietnamese, currency, digits and both NFC/NFD text. Every reported glyph source was the intended custom family; no system fallback remained. FontTools independently checked retained cmap coverage before publication. Browser evidence and request URLs are in checks.json. Screenshots are in this directory. Cart and admin captures use unsaved fixtures containing public catalog products; customer data and sessions were not changed.

The intentional role scale is documented in DESIGN.md. Serif display tracking stays at -.035em or wider; headings balance lines while the hero preserves its two phrase breaks. Existing small helper/data roles keep their compact sizes, and the control touch targets remain unchanged.
