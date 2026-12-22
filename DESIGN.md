---
name: FoodFast V2
description: A warm brand introduction and illustrated food menu with consistent shopping and management controls
colors:
  ink: "#293c31"
  muted: "#5e6b5e"
  orange: "#b4623d"
  orange-dark: "#91472d"
  peach: "#f0e1ce"
  surface: "#f6f1e8"
  line: "#ddd9cb"
  paper: "#fffdf8"
  forest: "#294e3e"
  white: "#ffffff"
  danger: "#b32222"
  success-text: "#195e32"
  success-surface: "#e9f5eb"
  error-text: "#952020"
  error-surface: "#fff0ee"
  field-border: "#aaa59d"
  focus: "#ba4e10"
  admin-background: "#f5f0e5"
  table-header: "#e9ece5"
  primary-hover: "#743721"
typography:
  brand-display:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "clamp(48px, 4.8vw, 76px)"
    fontWeight: 680
    lineHeight: 1.04
    letterSpacing: "-0.035em"
  wordmark:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "29px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "-1px"
  display:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "clamp(44px, 4.5vw, 68px)"
    fontWeight: 680
    lineHeight: 1.05
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "clamp(25px, 2.6vw, 36px)"
    fontWeight: 650
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "19px"
    fontWeight: 600
    lineHeight: 1.4
  body:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Familjen Grotesk, Segoe UI, sans-serif"
    fontSize: "15px"
    fontWeight: 600
rounded:
  field: "7px"
  control: "8px"
  compact-surface: "12px"
  photo: "14px"
  chip: "8px"
spacing:
  tight: "8px"
  small: "12px"
  regular: "20px"
  group: "25px"
  large: "30px"
components:
  brand-lockup:
    textColor: "{colors.forest}"
    typography: "{typography.wordmark}"
  brand-category:
    textColor: "{colors.ink}"
    rounded: "{rounded.compact-surface}"
  button-primary:
    backgroundColor: "{colors.orange-dark}"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    padding: "13px 23px"
    height: "50px"
  button-primary-hover:
    backgroundColor: "{colors.primary-hover}"
  button-light:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "13px 23px"
  button-outline:
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "13px 23px"
  navigation:
    textColor: "{colors.ink}"
    padding: "10px 0"
  meal-tile:
    textColor: "{colors.ink}"
    typography: "{typography.title}"
  input:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    rounded: "{rounded.field}"
    padding: "11px 14px"
    height: "50px"
  catalog-type:
    textColor: "{colors.ink}"
    rounded: "{rounded.field}"
    padding: "13px 14px"
    height: "50px"
  catalog-type-selected:
    backgroundColor: "{colors.forest}"
    textColor: "{colors.paper}"
    rounded: "{rounded.field}"
    padding: "13px 14px"
    height: "50px"
  category-chip:
    textColor: "{colors.ink}"
    rounded: "{rounded.chip}"
    padding: "11px 18px"
  category-chip-selected:
    backgroundColor: "{colors.orange-dark}"
    textColor: "{colors.white}"
    rounded: "{rounded.chip}"
    padding: "11px 18px"
---
# Design System: FoodFast V2

Account security extension: the existing form panels, labels, focus ring and orange actions also cover password changes, session revocation, TOTP and reset flows. Secret values are masked in review captures. Management search now submits GET `q` to the server with 25-row pagination; account-table mobile actions scroll with the table to preserve identity readability. The mobile admin menu exposes swipe guidance and brings the active destination into view.

## Overview

The shared source is public/css/font.css → public/css/app.css → public/css/refinement.css → public/css/warm-menu.css. The shipped brand-story.css layer adds the authorized identity, introduction surfaces and final catalog grid overrides. Shared form, account, email and management rules remain incumbent.

**Creative North Star: "The Photographic Food Menu"**

FoodFast retains its warm photographic menu world: food imagery, clear names and prices, and direct controls. Forest-green typography provides structure while muted terracotta marks actions and prices; cream and warm paper surfaces keep ordering legible. Home and about extend this world with an editorial brand introduction before ordering content, as recorded in .impeccable/surfaces/brand-home.md.

The same visual vocabulary continues into management with denser tables and forms. A flat f/loaf symbol and selectable FoodFast wordmark replace the former logo. The catalog combines the retained owner-provided atlas with original AI-generated food illustrations; the new table banner is also AI-generated. Familjen Grotesk is served locally with its OFL license. This is an extension of the incumbent world, not a palette or font replacement.

**Key Characteristics:**
- Food imagery leads the menu; generated illustrations are described as illustrations.
- Forest text and terracotta emphasis sit on warm paper and cream surfaces.
- Rounded controls remain distinct from rectangular photographic composition.
- Storefront spacing opens up; management tables keep records compact.

## Colors

### Primary

Muted terracotta provides brand emphasis and its darker companion carries current prices and primary actions. Forest green marks headings, selected food types and active management navigation.

### Neutral

Green ink carries primary text; muted green carries supporting copy. Warm paper, peach and cream surfaces create distinct sections without added ornament. White remains in shared controls and management tables. The line token separates tables, forms and content.

### Feedback

Success uses green text on a pale green surface. Danger uses dark red for errors and destructive actions.

**The Price Pair Rule.** Show the current price in strong orange text; show the previous price smaller and struck through only when it exceeds the current price.

## Typography

The local Familjen Grotesk variable face is the main family; Segoe UI and sans-serif are fallback faces. Font CSS and OFL.txt live in public/css. Vietnamese copy remains in sentence case.

The brand opening uses the brand-display token, 56px at 1100px and below, 46px at 700px and below, and 41px at 360px and below. Legacy menu-opening display remains available for its existing component. The wordmark uses the wordmark token, 25px on phones (23px at 360px), 26px in the admin sidebar and 30px in the mobile footer. Page titles use clamp(36px, 4vw, 54px). Body is 17px/1.6, 16px on phones. Product names are 20px (catalog names become 16px at 700px); current prices are 20px (17px on phones). Management uses 15px body, 14px/1.55 tables and 13px table headings. Local variable font weights span 400–700 with font-display: swap.

**The One Family Rule.** Use the local Familjen Grotesk family across shopping and management, with role changes carried by size and weight.

## Layout

Shopping content has a centered 1320px maximum width and 88px combined outer clearance, reduced to 48px at 1000px and 36px at 600px. Product grids show four columns, three at 850px and two at 600px. Menu sections use 64px vertical spacing (36px on phones); ordinary page sections use 42px top and 64px bottom (30px/44px on phones).

The 84px header becomes 72px on phones. Navigation folds into an explicit menu button at 850px; the menu destination exposes a category dropdown, which opens inline on phones. The introduction opening is a .9fr / 1.1fr split, at least 580px tall, with left copy and a right cover image positioned at 63% center. At 1100px it becomes 540px tall. At 700px copy stacks before a 300px minimum-height image, with 42px 24px 34px copy padding. Its image caption and explicit “Ảnh minh họa” label remain visible on phones; the final disclosure override restores the label after the earlier mobile rule.

Home has eight sections: opening, introduction, six food-type links, four featured meals, drink pairing, ordering steps, FAQ and contact. This composition belongs to brand-home.md rather than every surface. Categories use six columns, three at 1100px and two at 700px. Featured meals use four columns, two at 1100px. Introduction, pairing and FAQ use split compositions and collapse at 700px; ordering steps collapse from three columns to one. Desktop narrative sections use 64–96px vertical spacing; phone sections use 40–52px. The final drink pairing frame is square, overriding earlier responsive aspect ratios.

The catalog adds a 208px sticky food-type rail and 42px gap beside grouped meals in four columns (32px by 20px gaps). At 1100px meals use two columns. At 1000px the rail is 170px and the gap 24px. At 700px meal gaps become 26px by 14px; names become 16px with 46px minimum height (18px/52px on desktop). At 700px the rail becomes a labelled native selector with an explicit submit; grouped meals remain two columns. Group headings have thin dividers and result counts; search and category preserve each other in GET URLs.

Management keeps a 234px fixed sidebar and 32px work area inset. At 1000px the sidebar is 210px with 24px inset; at 600px it becomes horizontal top navigation and the inset becomes 18px. Forms use two columns and collapse to one on phones. Table regions scroll horizontally, have sticky headers and a 70vh maximum height (65vh on phones). Mobile tables retain a 690px minimum width with the last action column pinned right. Form actions remain sticky at the bottom.

## Elevation & Depth

Ordinary surfaces are flat. Form panels and checkout use tonal fills; table shells and order panels use thin boundaries. The account dropdown uses `0 10px 30px #2a211c20`; the pinned mobile table action column uses `-3px 0 6px #29211c0a` to mark its scrolling boundary.

**The Flat Surface Rule.** Separate ordinary content through surface color, spacing and thin borders; use the observed shadows for the dropdown and pinned table boundary.

## Shapes

Meal and gallery frames use 14px corners; existing large panels retain their established corners. Inputs use the smaller field radius, buttons use the control radius and compact table containers use the compact-surface radius. Category chips use 8px corners; removable filter tokens use 6px corners. Product photographs use square frames. Atlas images are clipped from a three-column, two-row source sheet; zoom and transform origin vary the gallery framing. Ordinary non-atlas images retain object-fit: cover.

## Components

### Buttons

Dark orange filled buttons carry main actions; white buttons serve dark or colored regions; outlined buttons carry secondary and cancellation actions. Buttons are semibold, with .18s background/color transitions and a .25s transform using cubic-bezier(.16,1,.3,1). Hover lifts buttons 2px; active returns them to rest. Shared keyboard focus is a 3px burnt-orange outline offset by 4px. Disabled buttons use #62574e, white text, .65 opacity and a waiting cursor. Quantity bounds disable the corresponding step button with a default cursor.

### Inputs / Fields

White fields have a 1px #aaa59d border, 50px minimum height, 11px 14px padding, visible 15px semibold labels, and 7px corners. Focus changes the border toward orange. Text areas resize vertically. Error messages use 14px red text; aria-invalid fields have a 2px red border. Grouped errors use #952020 on #fff0ee and success notices use #195e32 on #e9f5eb. Server messages carrying data-error-field are linked with aria-describedby and aria-invalid by app.js; admin inline errors remain visible beside their fields. Readonly admin identifiers use the quiet surface fill.

### Navigation

Desktop shopping links use medium weight and an orange underline for the current destination. Mobile navigation is explicitly expanded and collapsed. The account dropdown reveals account, management and logout actions. Admin navigation marks the selected section with forest fill and white text. Escape closes the open mobile menu or account dropdown and restores focus; outside clicks close the account dropdown.

### Chips

Legacy category chips retain their shared control styling. Catalog type links use 7px corners and a forest selected fill with warm-paper text; links expose aria-current. On phones a labelled native selector and “Xem món” submit replace the rail. Catalog filters use GET parameters timkiem and nhom_id, preserve each other when changed, and appear as removable tokens beside a result count. Clear-all and empty-result recovery return to the full catalog.

### Cards / Containers

Meal tiles keep image and copy outside a surrounding panel. The photo is the visual container; name, price and add action sit below it. The add action uses a pale cream fill with a forest icon, becoming forest with white on hover, and a 48px desktop target (44px on phones). Product image and hero hover effects are disabled when reduced motion is requested.

### Progress and management lists

Valid native submissions set aria-busy, disable the submit button and show “Đang tìm…” for GET or “Đang xử lý…” otherwise; checkout shows “Đang đặt hàng…”. Destructive row forms require native confirmation first. The pageshow handler restores buttons carrying saved original text. Management search submits GET q to the server across allowed fields, shows result totals and 25-row pagination; table regions are keyboard focusable and labelled.

Reduced motion removes transitions, animations, smooth scrolling and decorative image effects. The desktop opening entrance only runs when reduced motion is not requested.

### Product Gallery

A large square image is paired with four framing-view thumbnail buttons in equal columns (10px gaps, maximum 420px width). These are four crops of the same dish image, not four independent photographs. The selected thumbnail has an orange border and an explicit pressed state; choosing another thumbnail replaces the large image.

### Brand identity and category discovery

The new identity uses a flat, single-path SVG f/loaf symbol based on an original generated concept, plus selectable text rather than a raster wordmark. The desktop symbol is 43px, 32px on phones and 28px at 360px. Forest carries the light lockup; the footer reverses it to warm white. The favicon uses the same path and switches to peach for a dark color scheme. Category discovery links have square illustrations clipped to 12px corners, names and actual meal counts; hover changes the name to dark terracotta. They navigate to the existing catalog filter. FAQ uses native details/summary.

### Asset Provenance

The expanded catalog has 24 meals in six food types, four each: six retained meal IDs/prices and eighteen owner-authorized agent-selected additions. public/upload/foodfast-morning-source.webp remains the owner-provided reference atlas. public/upload/foodfast-bakery-source-1.webp through -3.webp and public/brand/brand-hero.webp are WebP exports of original AI-generated food illustrations and table imagery, not verified photographs of a kitchen or independent gallery views. FoodImage::frame maps each three-column/two-row sheet to four framing crops per dish. Existing upload files remain. Local Familjen Grotesk font CSS retains its OFL.txt license.

Source evidence: public/css/brand-story.css, public/css/warm-menu.css, resources/views/store/home.blade.php, resources/views/store/about.blade.php, resources/views/partials/brand.blade.php, public/brand/mark.svg, public/brand/favicon.svg and app/Support/FoodImage.php. Review captures: docs/security-screenshots/bakery-home-1440.png, bakery-home-390.png, bakery-catalog-1440.png, bakery-catalog-390.png, bakery-identity-light.png and bakery-identity-dark.png. Captures record rendered evidence; source remains authoritative for tokens.


**The Illustration Disclosure Rule.** Keep “Ảnh minh họa” visible in the home hero, including phones. Catalog, detail and cart use resources/views/partials/food-illustration-note.blade.php when FoodImage::frame recognizes the generated or reference sprite imagery. Ordinary uploaded images are not automatically classified or labeled as AI. The detail disclosure states that all four views are whole-dish and close-up crops of one image. Shared disclosure copy uses the existing muted form-note treatment (13px, 1.65 line height), not a new palette or component redesign. Source evidence includes the updated store/catalog.blade.php, store/detail.blade.php and store/cart.blade.php templates and the final brand-story.css override.

### Homepage banner motion

The owner rejected the abstract ThreeUI specimen stage as irrelevant to a bakery shop. Restore the bakery-table photograph, remove all abstract objects and demo controls, and preserve the forest text, cream surface, and terracotta menu action. Motion belongs to the food image: a localized pointer-following ripple in a custom Three.js photo shader. Do not replace food imagery with technology demonstrations. The photograph remains the primary subject, with “Ảnh minh họa” visible on desktop and mobile.

The photo interaction is triggered only by a mouse pointer. Lazy-load Three.js on demand, keep the original HTML image underneath, fade out and hide the canvas after pointer exit, and stop rendering when offscreen or hidden. Reduced motion and touch retain the static original. Evidence: `.impeccable/review/bakery-photo-motion/`. Sparse captures do not establish frame rate or sustained performance on physical phones. ThreeUI remains installed but its demo entry is not loaded by the homepage.

## Do's and Don'ts

### Do:
- Do use the new f/loaf lockup and owner-authorized imagery with its recorded provenance.
- Do give forms visible labels and controls the shared keyboard focus ring.
- Do preserve the hierarchy of meal image, name, current price and add action.
- Do collapse shopping grids and management navigation for smaller viewports.

### Don't:
- Don't invent discounts, ratings or independent gallery photographs; menu names and prices follow owner-authorized catalog changes.
- Don't apply the account dropdown shadow to every product tile.
- Don't treat decorative hover motion as necessary to complete a task.

### Email registration verification

The verification page reuses the existing narrow form panel, local font, dark primary action and shared focus/error treatments. Vietnamese copy states the six-digit code, ten-minute expiry, five attempts and sixty-second resend interval. The recipient is masked. Numeric inputmode and one-time-code autocomplete support phones; submission and resend remain ordinary POST forms with CSRF. Desktop 1440px and mobile 390px renders were reviewed; screenshots and functional results are in docs/REGISTRATION-AND-ACCOUNT-TESTS.md.

Account emails share a slim orange wordmark header, white letter surface and clear task heading. Registration uses a brown code field with six digits in one text node, spaced with letter-spacing so selection does not insert spaces. Password reset uses one orange action and a visible fallback URL; both point to the same backend-generated token link. Table layouts and inline styles support email clients, with email-safe Arial/Helvetica and plain-text alternatives. No scripts, remote imagery, tracking or pretend copy button are included. Both templates were reviewed at 1440/390/320px; demo values are labeled. See docs/EMAIL-DESIGN.md for functional tests and email-client limitations.
