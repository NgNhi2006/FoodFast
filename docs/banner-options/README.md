# Bếp Sớm — ten banner options

Review: http://127.0.0.1:8012/duyet-banner.html#tat-ca

Status: the owner selected option 06. It is now applied to the home hero with revised supporting copy: “Một chiếc bánh ngon, một ly bạn thích. Vậy là đủ cho bữa sáng thong thả hay một chiều nghỉ ngơi.” See `selected-06/` for desktop/mobile screenshots and checks across nine viewport widths (320–1440 px).

| Option | Slogan | Presentation |
| --- | --- | --- |
| 01 | Không cần dịp. Chỉ cần thèm. | Cream editorial split |
| 02 | Giòn một miếng. Mê cả ngày. | Bold heading, inset photo |
| 03 | Đói thì ghé. Mê thì ở lại. | Forest green, photo first |
| 04 | Bớt vội. Thêm ngon. | Centered copy, panoramic photo |
| 05 | Ngon không cần nói nhiều. | Full image, dark readable overlay |
| 06 | Ăn một miếng. Nhớ một tiệm. | White, arch photo |
| 07 | Bánh vừa gu. Ngày vừa ý. | Terracotta, cream text |
| 08 | Hẹn nhau một miếng ngon. | Two existing bakery/product photos |
| 09 | Ngọt vừa đủ. Mê vừa lâu. | Cocoa typographic poster |
| 10 | Chút bánh thơm. Cả ngày có vị. | Text framing a panoramic photo |

Home contact band now uses a compact photo/copy layout with the message action directly below the copy; it stacks on phones. Footer spacing is tightened on home.

Assets reuse the site's existing `public/brand/brand-hero.webp`, `public/media/products/02/20.webp`, approved SVG logo, and local Vietnamese fonts. No new raster assets were created. Existing provenance remains in the brand and product documentation.

Verification: `node work/check-banner-options.cjs` passed all 10 layouts at 1440, 390, and 320 px; page/text overflow, image loading, previous/next wrap, keyboard choice, overview selection, reload persistence, contact route, and JS errors. Results: `checks.json`. Desktop/mobile screenshots are alongside this file. Visually reviewed desktop overview and both contact layouts.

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