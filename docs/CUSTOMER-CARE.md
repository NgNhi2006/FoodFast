# Liên hệ & chăm sóc khách hàng

The contact page now offers the owner-provided Zalo channel **0337 674 824** at `https://zalo.me/0337674824`, support-topic shortcuts, a customer-care form and three practical help disclosures. The Zalo link opens on explicit user activation. No messages are sent to Zalo by the application.

## Customer flow

Customers can choose food/order advice, order support, feedback, partnership or another enquiry. The form stores name, phone, email, topic, optional customer-supplied order reference and a message of up to 2000 characters. Changing topics through the shortcut links preserves entered form values. Order-history support links prefill the topic and reference.

Messages enter the existing contact workflow with status `new`. The customer reference is saved as text; it does not automatically attach a message to an arbitrary order. Staff can review and assign the actual order/account in the existing management screen.

## Management

Open Administration → Chăm sóc khách hàng to filter messages by topic or status and search by customer details or supplied order reference. Existing assignments, notes, resolution and trash/restore continue to work.

Administration → Nội dung contains the published Zalo number, optional support email and support-hours text. The default Zalo number is in `config/shop.php`. Empty email/hours are omitted from the storefront. No unconfirmed opening hours or reply-time promises were added.

## Data and verification

Two migrations extend `lienhe`: preserve phone numbers as strings, allow longer messages, add topic/reference fields and convert text columns to utf8mb4 for Unicode messages. Existing records remain available; legacy submissions without a topic are accepted as other enquiries.

Tests: `tests/Feature/CustomerCareTest.php`, existing contact-submission coverage and `ShopOperationsTest.php`. Browser checks and screenshots at 1440, 1024, 768, 390 and 320px: `docs/customer-care/`; repeat with `node work/verify-customer-care.cjs`. Browser submissions are intercepted, so verification creates no customer messages in the live database and sends no external messages.
