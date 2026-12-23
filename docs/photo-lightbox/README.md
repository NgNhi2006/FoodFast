# Product photo lightbox

Owner request: remove rotation and use a simple expanded photo viewer with the website visible through a blurred backdrop, previous/next controls and a bottom thumbnail row.

Implemented in the shared product detail Blade, public CSS and JavaScript. The previous model entry point and frame sequence are no longer emitted by this page; existing source model/image files remain preserved. No new images were generated for this change. Displayed product imagery keeps its existing provenance in docs/product-gallery-assets.json and docs/gallery-v2/.

Interaction: 200ms open, 220ms decoded-photo fade with a 14px directional shift, 150ms close; reduced motion disables all animation. Rapid selections discard outdated decode completions. Zoom ranges from 1 to 3, with a simple 1/2 toggle, wheel, double-click/tap, pinch, and bounded drag panning. Keyboard focus stays inside the dialog; Escape and close restore the opener and page scrolling. Native lazy thumbnails are used as the picture source so atlas clipping remains correct. Non-atlas photographs use contain in the viewer to preserve the full image.

Verification: work/review-photo-lightbox.cjs passed at 1440, 390 and 320 pixels: arrows, wraparound, keyboard, thumbnails, rapid input, zoom/pan, touch swipe, double tap, pinch, focus cycling, Escape/reopen, no horizontal overflow, no model requests, no JavaScript errors. Reduced-motion, failed-image recovery and another product were also checked. Existing ProductGalleryTest passed (3 tests, 9 assertions). Screenshots and checks.json are in this directory.
