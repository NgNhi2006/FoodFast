# Add meals without leaving the page

Problem: every add POST redirected customers into the cart, interrupting browsing.

Shared product-card and detail forms now use a small fetch enhancement. Successful requests stay on the current URL and scroll position, update the header count from the server, and show a non-modal notification naming the meal/quantity with a View Cart link. A busy button prevents duplicate submission of the same form; separate meal additions are serialized to avoid simultaneous session writes. The server retains authoritative prices, quantity bounds, CSRF and account requirements. Native HTML requests return to the referrer (catalog fallback).

Guests receive a 401 JSON response and an explicit login action, without browser navigation. Expired/account-verification redirects remain background responses with an explicit account link. Limit errors remain on the page. Network uncertainty asks customers to check their cart before retrying; additive requests are never automatically repeated. Success notices expire after six seconds, pausing on hover/focus. Errors persist. Reduced motion disables entry and spinner animation.

Validation: CartPresentationTest passed (5 tests, 36 assertions), plus native/legacy cart regression tests (2 tests, 15 assertions). Browser review covers home, filtered catalog and detail at 1440/390px: same URL/scroll, correct selected quantity and badge, duplicate suppression, sequential additions, guest prompt, quantity limit, network recovery, button restoration and no overflow/JavaScript errors. Browser tests mock POST transport to avoid changing customer carts; server tests exercise actual endpoints against the test database. Screenshots are mocked-success previews using real catalog pages.

Files: work/review-add-to-cart.cjs, checks.json, notice-1440.png, notice-390.png. No new raster assets.
