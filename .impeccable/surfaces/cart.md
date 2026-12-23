# Cart

Mode: Operate. Primary target: resources/views/store/cart.blade.php. Related: public/css/cart.css, public/js/cart.js, app/Http/Controllers/CartController.php.

## Direction contract

THESIS: Make the chosen meals visible and put the amount due directly beside the order action.
OWN-WORLD: Preserve Bếp Sớm's Noto Serif Display headings and Be Vietnam Pro interface text, forest text, cream ground, warm product photographs and terracotta primary action; separate list rows with thin rules.
STORY: Review photographs and amounts, adjust quantities, fill delivery details, and submit an order.
FIRST VIEWPORT: Desktop title and add-more link above a broad photo list and narrower delivery panel. Each row has a square photograph, name, unit price, quantity stepper and subtotal. The panel ends with COD information, total and order action. Phones use compact rows and a single-column form.
FORM: Existing photographic menu, expanded through precise alignment and explicit image dimensions; no new visual world or raster assets.
FINISH: Quantity edits update amounts in place after decoding the server response; serialized saves prevent cross-row races, and error retry preserves saved amounts. Reduced motion removes transitions. Browser fixtures cover five widths and server tests protect price units and native ordering.

Add-to-cart flow: homepage, catalog and detail submissions stay on the current page and keep scroll/filter state. A compact bottom-corner notice confirms the named item and quantity, with an explicit View Cart link. The header count updates only from a successful server response. Login, limits and uncertain network outcomes appear in the same notice without forced navigation. Native submissions return to their referring page.
