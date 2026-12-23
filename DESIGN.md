---
name: Bếp Sớm
description: A warm brand introduction and illustrated food menu with consistent shopping and management controls
colors:
  ink: "#293c31"
  logo-cocoa: "#673c26"
  logo-terracotta: "#c76b35"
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
    fontFamily: "Noto Serif Display, Georgia, serif"
    fontSize: "clamp(60px, 5.7vw, 92px)"
    fontWeight: 500
    lineHeight: 1.17
    letterSpacing: "-0.035em"
  wordmark:
    fontFamily: "Noto Serif Display, Georgia, serif"
    fontSize: "29px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "-1px"
  display:
    fontFamily: "Noto Serif Display, Georgia, serif"
    fontSize: "clamp(36px, 4vw, 58px)"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Noto Serif Display, Georgia, serif"
    fontSize: "clamp(25px, 2.6vw, 36px)"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Noto Serif Display, Georgia, serif"
    fontSize: "22px"
    fontWeight: 500
    lineHeight: 1.3
  body:
    fontFamily: "Be Vietnam Pro, Segoe UI, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.7
  label:
    fontFamily: "Be Vietnam Pro, Segoe UI, sans-serif"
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

The shared source is public/css/font.css → public/css/app.css → public/css/refinement.css → public/css/warm-menu.css. The shipped brand-story.css layer adds the authorized identity, introduction surfaces and final catalog grid overrides. Page-specific styles follow; public/css/typography.css loads last in storefront and management layouts. Transactional email typography is independent of the website font system.

**Creative North Star: "The Photographic Food Menu"**

FoodFast retains its warm photographic menu world: food imagery, clear names and prices, and direct controls. Forest-green typography provides structure while muted terracotta marks actions and prices; cream and warm paper surfaces keep ordering legible. Home and about extend this world with an editorial brand introduction before ordering content, as recorded in .impeccable/surfaces/brand-home.md.

The same visual vocabulary continues into management with denser tables and forms. A flat f/loaf symbol and selectable FoodFast wordmark replace the former logo. The catalog combines the retained owner-provided atlas with original AI-generated food illustrations; the new table banner is also AI-generated. The initial Familjen Grotesk implementation was later replaced by the owner-approved serif/sans system described under Typography; the warm palette remains.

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

The owner requested a complete web typography replacement using a serif-heading/sans-body reference. Noto Serif Display carries storefront headings and product names; Be Vietnam Pro carries body copy, navigation, controls, form fields, prices and management tables. Management page titles use the serif, while dense secondary headings remain sans. The approved SVG wordmark is unchanged. Font definitions are in public/css/font.css, and the final role/scale overrides in public/css/typography.css load after each page's styles. Vietnamese copy remains in sentence case.

The owner-selected home banner is option 06: “Ăn một miếng. Nhớ một tiệm.” on two upright serif lines, cocoa then forest, with a green menu action. The revised supporting copy reads “Một chiếc bánh ngon, một ly bạn thích. Vậy là đủ cho bữa sáng thong thả hay một chiều nghỉ ngơi.” The white-paper split uses an inset arch-topped photo; below 801 px it stacks copy before photo. Scoped `home-hero.css` supersedes the older hero typography rules, using 40–70px desktop headings and 34–53px phone/tablet headings. Evidence: docs/banner-options/selected-06/. Section headings retain their existing 31–52px hierarchy; account headings are 38/34/32px and product names 22/20/19px across desktop/phone/narrow phone. Body is 16px/1.7; helper roles remain 12–15px and controls retain their existing touch sizes. Management is 14px body and 13px tables. Be Vietnam Pro uses 400/500/600/700; Noto Serif Display uses 500 with normal and true italic faces. All six WOFF2 files are local, use swap, and retain Vietnamese precomposed and decomposed characters. Sources, OFL licenses and file provenance are in public/fonts/bep-som/.

**Font roles.** Use the serif for expressive titles and the sans for reading and operating the site. Do not re-typeset the approved logo. Keep prices and quantities tabular, and preserve Vietnamese accents without fallback glyphs. Verification: docs/typography-v2/.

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

### Login and registration refinement — 23 December 2026

Account forms use a bounded bakery table photograph with plain copy beside a compact form, login/registration navigation and a slim footer. Existing brand typography and colors remain. Forms pair fields at wide desktop widths and become single-column below 1100px; the photograph is hidden below 760px. Labels remain visible, errors sit below their fields, and password visibility controls stay inside the inputs. The original image asset is reused without new generation.

Registration is a continuous task on /dang-ky. Sending the verification email replaces the details form with a masked-email/code step in place. One numeric six-digit input supports paste and one-time-code autofill; resend has the server's remaining 60-second cooldown. Pending registration resumes on reload, and the old verification GET redirects into registration. Successful verification shows an inline success state and a login action. Password fields, including revealed fields, are cleared after successful sending; no browser storage is used. Original hashing, ten-minute expiry, five-attempt limit, session binding, server-owned customer role and activation remain. Native forms preserve the same flow with redirects, and legacy login/register URLs use the same styling. Sources and verification: docs/account-redesign/.

### Cart and checkout refinement — 23 December 2026

The cart uses a flat photographic list beside a compact warm-cream delivery panel. Product photographs have explicit 108px square anchors (84px/64px on phones), fixing the former collapsed anchors around absolutely positioned picture contents. Rows align product name/unit price, a bordered minus/input/plus control and the line total. Phones stack the image and description above a shared quantity/total row; fields become one column. The summary and terracotta order button remain adjacent inside the delivery panel. Empty carts reuse the existing bakery table hero, with a direct menu link.

Quantity edits save after a 300ms pause and update server-calculated VND amounts without navigating. Saves are serialized across rows; checkout/removal waits while they are pending. Errors restore the saved quantity and expose a retry action. Native POST forms, CSRF, quantity bounds and checkout validation remain available. Review: docs/cart-redesign/; styles and enhancement load only on the cart route.

Adding a meal from the homepage, catalog or detail page does not open the cart. The shared enhancement serializes authenticated POSTs, updates the header quantity, and shows a warm-white 410px notification at bottom right (12px viewport margins on phones), naming the meal and added quantity with a View Cart action. Success dismisses after six seconds unless hovered/focused; errors remain until dismissed or replaced. Login is offered explicitly without changing the current page. Network uncertainty never triggers an automatic additive retry. Native submissions return to their referring page, with the catalog as fallback. Review: docs/add-to-cart/.

### Product Gallery

A large square image is paired with the available distinct gallery images in thumbnail buttons (10px gaps, maximum 420px width). FoodImage::gallery deduplicates repeated files and framing crops. Existing generated product views keep their recorded provenance; they are not verified photographs.

The owner replaced product spin and 3D viewing with a photo lightbox. Clicking the main photograph opens a transparent full-window native dialog over a dark backdrop (68% opacity, 8px blur), leaving the website visible behind it. A product title and image count sit at top left, zoom and close controls at top right, previous/next arrows at the sides, and a horizontally scrolling thumbnail row below. The active thumbnail has a warm-white border and an explicit pressed state. Arrow keys and touch swipes change images with a short fade and 14px movement; decoding completes before a new image replaces the current image. Wheel, double click/tap, pinch and the zoom button enlarge the photograph; dragging pans it. Escape, the close button or the empty stage closes the dialog and restores focus and body scrolling. Reduced motion disables transitions. The storefront no longer loads the GLB or a spin-frame sequence for this viewer. Sources: resources/views/store/detail.blade.php, public/css/product-gallery.css, public/js/product-gallery.js. Verification: docs/photo-lightbox/checks.json.

### Brand identity and category discovery

The new identity uses a flat, single-path SVG f/loaf symbol based on an original generated concept, plus selectable text rather than a raster wordmark. The desktop symbol is 43px, 32px on phones and 28px at 360px. Forest carries the light lockup; the footer reverses it to warm white. The favicon uses the same path and switches to peach for a dark color scheme. Category discovery links have square illustrations clipped to 12px corners, names and actual meal counts; hover changes the name to dark terracotta. They navigate to the existing catalog filter. FAQ uses native details/summary.

### Asset Provenance

The expanded catalog has 24 meals in six food types, four each: six retained meal IDs/prices and eighteen owner-authorized agent-selected additions. public/upload/foodfast-morning-source.webp remains the owner-provided reference atlas. public/upload/foodfast-bakery-source-1.webp through -3.webp and public/brand/brand-hero.webp are WebP exports of original AI-generated food illustrations and table imagery, not verified photographs of a kitchen or independent gallery views. FoodImage::frame maps each three-column/two-row sheet to four framing crops per dish. Existing upload files remain. The former font license is preserved; active font sources and OFL licenses live in public/fonts/bep-som/.

Source evidence: public/css/brand-story.css, public/css/warm-menu.css, resources/views/store/home.blade.php, resources/views/store/about.blade.php, resources/views/partials/brand.blade.php, public/brand/mark.svg, public/brand/favicon.svg and app/Support/FoodImage.php. Review captures: docs/security-screenshots/bakery-home-1440.png, bakery-home-390.png, bakery-catalog-1440.png, bakery-catalog-390.png, bakery-identity-light.png and bakery-identity-dark.png. Captures record rendered evidence; source remains authoritative for tokens.


**The Illustration Disclosure Rule.** Keep “Ảnh minh họa” visible in the home hero, including phones. Catalog, detail and cart use resources/views/partials/food-illustration-note.blade.php when FoodImage::frame recognizes the generated or reference sprite imagery. Ordinary uploaded images are not automatically classified or labeled as AI. The detail disclosure states that all four views are whole-dish and close-up crops of one image. Shared disclosure copy uses the existing muted form-note treatment (13px, 1.65 line height), not a new palette or component redesign. Source evidence includes the updated store/catalog.blade.php, store/detail.blade.php and store/cart.blade.php templates and the final brand-story.css override.

### Homepage banner motion

The owner rejected the abstract ThreeUI specimen stage as irrelevant to a bakery shop. Restore the bakery-table photograph, remove all abstract objects and demo controls, and preserve the forest text, cream surface, and terracotta menu action. Motion belongs to the food image: a localized pointer-following ripple in a custom Three.js photo shader. Do not replace food imagery with technology demonstrations. The photograph remains the primary subject, with “Ảnh minh họa” visible on desktop and mobile.

The photo interaction is triggered only by a mouse pointer. Lazy-load Three.js on demand, keep the original HTML image underneath, fade out and hide the canvas after pointer exit, and stop rendering when offscreen or hidden. Reduced motion and touch retain the static original. Evidence: `.impeccable/review/bakery-photo-motion/`. Sparse captures do not establish frame rate or sustained performance on physical phones. ThreeUI remains installed but its demo entry is not loaded by the homepage.

### Approved Bếp Sớm identity

The owner selected logo proposal 03 and renamed the shop Bếp Sớm. The master is the approved stacked soft-serif wordmark in cocoa `#673c26`, with a terracotta `#c76b35` sunrise underline, traced as `public/brand/bep-som-logo.svg`. Use that artwork instead of re-typesetting it or adding the former f/loaf icon. The footer uses a light monochrome version; the favicon uses the capital B from the same artwork. Header width is 92px on desktop and 76px on phones; footer width is 132px/118px. Normal interface typography now follows the Noto Serif Display / Be Vietnam Pro roles above. See `docs/BRAND-BEP-SOM.md` for source provenance, email assets and renamed surfaces. This approved identity supersedes the earlier logo notes.

## Do's and Don'ts

### Do:
- Do use the approved Bếp Sớm proposal 03 wordmark and owner-authorized imagery with their recorded provenance.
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

### Owner correction: banner 05
The owner corrected the choice from 06 to 05. The live home now shows “Ngon không cần nói nhiều.” in cream sans and warm italic serif on a full bakery image with a dark readable overlay. Lead: “Một chiếc bánh ngon, một ly bạn thích. Còn chờ gì nữa, chọn món thôi.” Cream menu action, existing story anchor. This supersedes the option 06 status and hero layout above. Mobile retains the photo background and a comfortably spaced single copy column. Verification: docs/banner-options/selected-05/checks.json, all nine viewport widths 320–1440 px pass; desktop and mobile screenshots reviewed. No font or raster assets changed.
### Banner 05 phone refinement
Phone slogan enlarged from 28px to 39px at 390px viewport (34–48px across the mobile range); italic line is 1.28em. The photo overlay now fades toward the bottom so the bread remains visible, while the copy keeps a darker background. Desktop overlay also lightened. Latest lead: “Bánh mặn cho bữa sáng, bánh ngọt cho giờ nghỉ. Thêm một ly yêu thích, chọn món cho hôm nay nhé.” This replaces earlier lead copy. Rechecked nine widths (320–1440 px), no text clipping or horizontal overflow; screenshots/checks in docs/banner-options/selected-05/ updated and phone screenshot visually reviewed.
### Approved poetic lead (02 + 08)
The owner selected both lines. Live lead: “Một miếng bánh thơm, một ngụm cà phê ấm. Buổi sáng chẳng cần gì nhiều để trở nên dịu dàng.” A separate warm italic two-line verse follows: “Bánh thơm một góc bàn, / cà phê ấm một góc lòng.” Body measure and paragraph spacing are scoped to the home hero; mobile uses 15px lead (14px at <=360px) and 23px verse (21px at <=360px). Nine-width checks passed and updated 390px screenshot visually reviewed in docs/banner-options/selected-05/. This supersedes earlier supporting copy.
### Current home heading
Owner removed “Ngon không cần nói nhiều.” entirely, including the document title. The approved verse 08 is now the main h1: “Bánh thơm một góc bàn, / cà phê ấm một góc lòng.” Lead 02 remains below it. Scoped warm italic serif heading is responsive, 28–44px on phones/tablets. Nine-width verification passed and mobile render reviewed; this supersedes the earlier slogan and verse ordering.
### Current banner: poetic options 03 + 06
Owner replaced options 02/08 with 03/06. Heading: “Mùi cà phê giữ chân buổi sáng, hương bánh thơm níu lại chút bình yên.” Lead: “Gói chút hương bánh vào ngày mới, để những điều bình thường cũng hóa thân quen.” Desktop heading has two clauses; mobile breaks each clause at a phrase boundary for four readable lines. Existing brighter food image, menu action and story link are retained. Latest nine-width checks pass (320–1440px); desktop and phone screenshots visually reviewed in docs/banner-options/selected-05/. This is the current copy and supersedes previous banner text.
### Current banner: bright cream and unobstructed phone photo
Owner requested compact prominent type and a brighter banner matching the site palette. Home CSS is consolidated into one scoped stylesheet. Desktop uses a warm cream fade into the un-darkened bakery image; forest upright serif and terracotta italic lines give the approved poem hierarchy. Mobile places copy on solid cream above a separate bright food image, with no image/text overlap and no overlay. Approved options 03/06 remain unchanged. Nine widths (320–1440px) pass overflow, clipping, image, menu-action, and mobile copy/photo separation checks. Desktop/390px screenshots visually reviewed in docs/banner-options/selected-05/. This supersedes the previous dark photo treatment.
### Corrected ordering: 03 first, 06 below
The owner's correction places the exact option 03 as the main heading: “Gói chút hương bánh vào ngày mới, để những điều bình thường cũng hóa thân quen.” Exact option 06 is the supporting paragraph: “Mùi cà phê giữ chân buổi sáng, hương bánh thơm níu lại chút bình yên.” The cream layout and separate mobile image remain. Nine-width checks pass; this ordering supersedes previous notes.
### Larger phone heading
Owner requested a stronger option-03 heading on phones. Mobile display size is now clamp(32px,8.7vw,42px), up from 22–27px at narrow phone sizes. Phrase blocks wrap with balanced lines, with a pause between the green and terracotta clauses. Option 06 and the separate unobstructed lower image remain unchanged. Nine-width checks, including copy/photo separation, pass; 390px and 320px renders visually reviewed in docs/banner-options/selected-05/.
### Compact flowing phone poem
Removed forced phrase breaks on mobile: inner spans now flow inline inside each clause. First clause is 28–36px; the longer italic clause is 0.9em to preserve phrase continuity. At 390px the heading reads in four lines rather than five fragmented lines. Reduced mobile padding, paragraph/action gaps and photo height; photo remains separately below copy with no overlap. Exact options 03/06 unchanged. Nine-width checks pass; 390px and 320px renders reviewed, current screenshots in docs/banner-options/selected-05/.
### Home ordering guide and FAQ
Replaced the oversized three-column instructions with a cream two-column ordering section: compact heading and catalog action on the left, three numbered linked rows on the right. Mobile stacks introduction and steps. FAQ heading is 30px desktop/29px phone; native disclosures have plus/close icons and exclusive opening. Existing account, COD, and order-management facts remain unchanged. Source: home-guide.css and home.blade.php. Evidence: docs/home-guide/, five responsive widths pass route/overflow/keyboard/disclosure checks; desktop and phone renders reviewed.
### Aligned blocks and explicit ordering FAQ
Removed the contact card's 1120px width cap so ordering guide, FAQ and contact card share the same container edges. FAQ is now a single column with “Hỏi đáp về đặt hàng” above the question list and explicit selection instructions. Reworded answers describe concrete login/registration, COD and order-management actions without changing business behavior; relevant account/order links remain. The open answer gets a light cream surface. A contact-help row sits after all questions. Five-width functional checks pass; equal left edges and widths verified at 1920, 1440, 820, 390 and 320px (alignment-checks.json). Desktop and phone aligned screenshots reviewed. Supersedes earlier two-column FAQ layout.
### Detailed ordering help
Expanded the FAQ from three brief answers to six task-specific guides: registration/email confirmation/login; selecting items and checkout; editing quantities/removing items; COD payment; viewing orders; canceling an order. Answers use numbered steps and actual UI labels verified against auth/form.blade.php, cart.blade.php, orders.blade.php, CartController and cart.js. Registration labels are “Gửi mã xác nhận” and “Xác nhận và tạo tài khoản”. Cancellation explains confirmation and that a canceled order leaves the list; no delivery/status promises added. Standard five-width guide checks pass. All six expanded answers also checked at 1440, 390 and 320px for steps and overflow; phone expanded-ordering screenshot reviewed. Evidence: detailed-checks.json and detailed-answer-390.png in docs/home-guide/. No user data or backend behavior changed.
### Smooth FAQ disclosure motion
Native details content now expands with a 320ms decelerating height transition and subtle opacity change; closing uses 240ms. The plus/close icon follows the same easing and the open cream background fades. The browser's native exclusive question behavior and keyboard semantics remain intact; no JS or dependency added. Unsupported browsers retain native instant disclosure. Reduced-motion preference removes all these transitions. Verified intermediate opening/closing heights on 1440/390px, interrupted rapid toggles, switching questions, keyboard operation and reduced motion; existing five-width checks also pass. Evidence: docs/home-guide/motion-checks.json; reproducible with work/check-faq-motion.cjs.

### Administration operations extension — 23 December 2026
The administration is an Operate surface, extending the existing Bếp Sớm identity. Source: `public/css/operations.css`, `public/js/operations.js`, `resources/views/admin/operations/` and the admin layout. Preserve the approved wordmark. Dense administration titles now use Be Vietnam Pro at 28px/25px (desktop/phone), superseding the older serif admin-title note above; 17px section headings, 13–14px desktop UI/data, 16px phone inputs, 11–12px genuinely secondary metadata/statuses. Warm paper #f6f1e8, near-white panels #fffdf8, forest #294e3e primary actions and ink #293c31 inherit the brand. Semantic fills distinguish pending/partial, preparing, delivery, completed/paid and cancelled with visible words. Panel/control corners are restrained at 7–8px; compact state labels use 5px, fields 6px.

A 240px desktop rail contains sixteen real destinations with a scrollable navigation region and a separate bottom store link. Tablet/phone use a native disclosure; Escape closes it and returns focus. Header has breadcrumbs, order search, actual pending count and session actions. On phones, order filters collapse and order records/line items become labeled rows. Remaining wide ledgers retain native horizontal scrolling with an explicit cue and no sticky final column. Numbers use tabular numerals and money aligns right.

Dashboard priority spans all waiting work; metrics distinguish dated order value from dated cash receipts. Imported records remain explicitly unclassified/undated. Kitchen returns only preparation data, polls every 20 seconds and announces changes without replacing active forms; sound requires opt-in. Server actions validate permissions, state and stale versions, with transaction-backed order/stock/cash history. Motion is limited to 150ms control-color feedback with a reduced-motion path. No new raster assets were introduced. Render/interaction evidence: `docs/operations/`; operating rules and limitations: `docs/ADMIN-OPERATIONS.md`. This extension preserves other surfaces and the existing design sidecar.


### Expanded introduction — 23 December 2026
The about page is a Read surface within the existing Bếp Sớm identity. It explains the shop’s bakery and drinks offering, everyday meal occasions, six live menu groups, ordering experience and contact path. Preserve the cream/forest/terracotta palette, serif headings and sans body. Desktop uses a split editorial introduction, wide existing hero photograph and three-column photographic menu; phones stack the content with generous reading spacing. Menu examples and photographs come from sellable products in visible categories. Administrator-provided about text still replaces the default story. All imagery is reused from existing approved assets with illustration captions; no storefront, founding, sourcing or opening-hour claims were added. Verified images, category links and absence of overflow at 1440, 768, 390 and 320px. Evidence: docs/about/; repeat with work/verify-about-page.cjs.

### Owner-requested caption removal
The owner explicitly requested removal of all storefront “Ảnh minh họa” labels and equivalent image-disclosure text. This supersedes the earlier Illustration Disclosure Rule and the about-page caption note. Keep the photographs and ordinary descriptive captions; retain asset provenance in project documentation.

### About-page unslop revision
Owner authorized rewriting the brand story after the unslop audit. The Read surface now opens with a balanced text/photo split and an authored story about the Bếp Sớm name, followed by three live favourite products, compact category links, culinary/service intentions and one practical ordering/contact block. The illustrative brand narrative is owner-authorized copy, not verified history; no address, hours, awards, sourcing or physical-location claims were invented. This supersedes the previous six-card menu and separate ordering-step layout. Preserve the existing logo, palette and font families; headings use upright text without terminal periods, body uses a consistent reading scale, links use 16px arrows, spacing follows 4px steps. Existing imagery is reused. Pass informed by unslop by Damir Sokolovsky (@heydamir), CC BY 4.0. Desktop height is 3179px; 390px phone height drops from 7489px to 4598px and the hero photograph moves from y=955px to y=531px. Four-width image, navigation, focus styling and overflow review: docs/about/verification.json and about-*.png.

### Chuyện Bếp Sớm editorial surface
The owner approved replacing Tin tức with Chuyện Bếp Sớm and publishing the six proposed articles. The Read surface uses a single photographic featured article, topical text navigation, dated article summaries and spacious article pages. Preserve existing brand colors, logo and font families. Article bodies have a 720px reading width, upright 17px desktop/16px phone copy and clear section headings. Relevant live products and two further stories follow each article. Reuse existing hero and food photographs; no new image-generation assets or illustration labels. Storefront uses /chuyen-bep-som with legacy /tin-tuc compatibility. Metadata and revision restoration are managed in the existing content editor. Five-width checks at 1440, 1024, 768, 390 and 320px cover every starter article, imagery, topics, empty state, related products and overflow. Evidence: docs/journal/; setup and editor notes: docs/JOURNAL.md.

Article alignment correction: article headline, cover, prose and footer now share one 800px maximum reading width. Desktop cover ratio is 16:9; phone proportions remain responsive. This supersedes the earlier independent 960px cover, 800px header and 720px body widths. Browser measurements confirm matching left/right edges at 1536, 1024, 390 and 320px.

Article reading rails: the owner requested useful content in both desktop margins. At ≥1280px, use a sticky left contents list and right compact live product/photo/price suggestions plus a contact link, with the aligned article in the center. The contents list follows the current section. Below that width, use a native collapsed disclosure and stack related products after the prose. Replace, rather than duplicate, the previous bottom product grid. Verified aligned header/cover/body/footer, sidebar separation, contents navigation, active section and no overflow at 1920, 1440, 1280, 1024, 390 and 320px. Evidence: docs/journal/reading-rails-*.png; work/verify-journal-rails.cjs.

Owner-requested wider article layout: desktop article containers now use the viewport with 32px outside margins instead of the 1320px cap. The center column expands between responsive 180–260px contents and 240–340px product rails; title, cover, prose and footer remain aligned. Both rails begin beside the article heading and remain sticky through the story. Product thumbnails increase to 88px with readable 14px names/prices; large-screen prose uses 18px text. Desktop and phone alignment, navigation and overflow checks pass at six widths. This supersedes the previous fixed 800px center column.

Read-next correction after the wide-layout change: related-story photographs must not expand with the article viewport. Use compact image/text rows with fixed 160px desktop, 144px tablet and 104px phone thumbnails, 20px/18px titles and two-line excerpts. The section is titled “Đọc tiếp từ Bếp Sớm”; omit reading estimates from phone recommendations to prevent fragmented metadata. Preserve the main list and wide reading rails. Reviewed with unslop (Damir Sokolovsky, CC BY 4.0); evidence and scope: docs/journal/unslop-read-next.md and read-next-*.png.

### Customer-care contact page
The owner requested a customer-care area and supplied Zalo 0337674824. The Operate surface keeps the existing brand, with clear heading and a two-column support/form layout, a warm Zalo contact block, plain support-topic rows and native help disclosures. Tablet pairs Zalo with support links; phones stack the sections. Form controls have persistent labels, 16px input text, topic selection, optional order reference and a 2000-character message counter. Topic shortcuts preserve draft form values. Actual requests enter the existing administrative contact workflow with topic filters and reference search. Published content can override the Zalo number and add optional email/hours. No fabricated contact information or service-hour claims. Five-width render and interaction evidence: docs/customer-care/; operating notes: docs/CUSTOMER-CARE.md.
