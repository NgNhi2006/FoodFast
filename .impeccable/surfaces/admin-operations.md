# Bếp Sớm administration
Primary target: resources/views/layouts/admin.blade.php
Related targets: resources/views/admin/operations, public/css/operations.css, public/js/operations.js
Mode: Operate.

## Direction contract
THESIS: A working shift desk makes orders requiring attention the first task; the dashboard uses actual records and a cash ledger rather than decorative analytics.
OWN-WORLD: Preserve the approved logo, cream, forest, cocoa and terracotta. Be Vietnam Pro carries compact titles, forms and data. Flat paper tables, 1px dividers, 7–8px controls and panels; brand expression stays in the logo.
STORY: See what needs attention, open an order, move it through valid states, prepare food, record money actually received, and reconcile the original records.
FIRST VIEWPORT: Desktop has a 240px navigation rail, compact breadcrumb/session header, 28px page title and right-aligned action. Date controls precede the reception queue; a state strip and ledger distinguish processing, sales value and cash. Phones collapse navigation and turn order rows into labeled records.
FORM: Existing management surface extended to the explicitly requested operational structure; seed: none (pinned), “Bắt đầu bằng khung quản trị và luồng vận hành đơn hàng”.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Interaction
Native forms and server validation remain usable without JavaScript. Only color feedback has 150ms transitions, with reduced-motion support. Kitchen polling announces changed records without replacing an active form. Sound requires an explicit toggle. Status transitions, receipts and stock movements have server-side serialization and audit records.


## Verification
Browser evidence uses the isolated foodfast_v2_test database on port 8013. The shipping URL is /quan-tri on port 8012. Required captures: dashboard/orders/kitchen/inventory at 1440, 768 and 390px, order detail at 1440 and 390px. Mobile order filters collapse, line items expose locked quantity/unit price, and other ledgers show horizontal-scroll cues with sticky final columns removed. Independent finish review and its correction verdict are recorded in docs/operations/REVIEW.md. See docs/ADMIN-OPERATIONS.md for usage and remaining integration boundaries. No shipping raster was added.
