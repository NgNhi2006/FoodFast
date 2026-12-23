# Chuyện Bếp Sớm

The storefront news destination is now `/chuyen-bep-som`; `/tin-tuc`, its numbered article URLs and the existing legacy news aliases remain readable. The navigation, footer, article breadcrumbs and content-management labels use Chuyện Bếp Sớm.

## Published starter articles

1. Vì sao tiệm mang tên Bếp Sớm?
2. Lần đầu ghé Bếp Sớm, thử món nào?
3. Croissant bơ nên dùng cùng đồ uống gì?
4. Bánh mì trứng hay toast bơ trứng cho bữa sáng?
5. Ba món bánh cho người thích chocolate
6. Gợi ý chọn bánh và nước khi đặt cùng đồng nghiệp

The first article is featured. The set contains brand storytelling and meal suggestions, without invented opening hours, promotions, nutritional claims or awards. Photographs reuse the existing approved hero and menu assets. Product recommendations resolve against the live sellable catalog; hidden or removed products are omitted from related products.

## Editing

Open Administration → Nội dung → Chuyện Bếp Sớm · Bài viết. Edit title, topic, cover, introduction, body, related products and featured priority. Use a separate `## Heading` paragraph for section headings; leave a blank line between paragraphs. Text remains escaped when rendered. Existing plain-text articles still work.

Drafts and withdrawn articles stay out of public lists and detail routes. Preview includes the article and its related products. Saving a version records the previous text and editorial metadata; restore puts the old version into draft. Stale full-editor submissions are rejected, including metadata-only changes.

The four topics are Món mới của tiệm, Chuyện trong bếp, Ăn gì hôm nay and Thông báo & ưu đãi. Empty topics show a return-to-all action. Topic selection is retained during pagination. A configured legacy shop bulletin remains visible on the new list.

## Setup and verification

Run the additive migration with `php artisan migrate --force`, then `php artisan db:seed --class=BepSomJournalSeeder --force`. The specific seeder adds missing starter slugs only and never overwrites edits. It has already run on the local foodfast_v2 database.

Backend coverage: `tests/Feature/ShopJournalTest.php` and the existing `ShopOperationsTest.php`. Browser verification: `node work/verify-journal.cjs`. Screenshots and five-width results are in `docs/journal/`.

## Reading rails

Desktop articles at 1280px and wider use the previously empty side margins for a sticky section index and compact related-product links with current prices. The article title, cover, body and footer retain matching edges within the middle column. The section index highlights the current heading and jumps to generated unique anchors. Narrow screens show a native collapsed contents disclosure before the body and the product/contact block after it. No duplicated product grid is rendered. Repeat interaction and alignment checks with `node work/verify-journal-rails.cjs`.
