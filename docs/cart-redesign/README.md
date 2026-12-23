# Cart refinement

Problem: the photo anchor had no definite width around the absolutely positioned FoodImage picture, so the photographs collapsed. The page also separated the order total from checkout and required a reload for every quantity change.

Changed: shared cart Blade, cart-only CSS/JavaScript, two small shared SVG icons, and an optional JSON response from the existing quantity endpoint. Main ordering, native forms, CSRF and price units are preserved. No shipping charges or discounts were invented. Existing product pictures and brand/brand-hero.webp are reused; their provenance remains in the existing gallery/brand documents. No new image generation.

Validation: CartPresentationTest passed (3 tests, 21 assertions), and the existing checkout/ownership test passed (1 test, 19 assertions). Browser fixtures passed at 1440, 1024, 768, 390 and 320px: visible photos, rapid stepper input, serialized updates, subtotal/total/badge sync, failed-save rollback and retry, required delivery fields, no horizontal overflow or JavaScript errors. Empty-state captures cover desktop and phone.

Browser screenshots use an unsaved demo cart with actual catalog meals, rendered by work/render-cart-preview.php. Quantity HTTP responses are mocked only in the browser review script; actual endpoint behavior is covered separately by the server tests. No customer session, account or order was created or changed for these previews.

Review scripts: work/review-cart-redesign.cjs and tests/Feature/CartPresentationTest.php. Results: checks.json and cart-*.png / empty-*.png in this directory.
