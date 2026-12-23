# Bếp Sớm

Quản trị vận hành: [http://127.0.0.1:8012/quan-tri](http://127.0.0.1:8012/quan-tri). Xem [hướng dẫn ca bán, đơn, thu tiền, nội dung và phân quyền](docs/ADMIN-OPERATIONS.md).

Bakery storefront with owner-approved logo proposal 03. FoodFast V2 remains the technical project name.

Laravel 13 migration of the existing FootFast shop, with a redesigned Vietnamese storefront and management interface. Existing business tables, product fields and photographs are preserved.

On the prepared Windows machine, open Start-FoodFastV2.cmd.

- Storefront: http://127.0.0.1:8012
- Management: http://127.0.0.1:8012/quan-tri
- Independent MariaDB: 127.0.0.1:3307, database foodfast_v2

Use an existing account. No frontend build is needed: Blade serves the local CSS, JavaScript and licensed local font directly.

Optional ThreeUI effects are installed with a reusable Blade component. See [the Vietnamese ThreeUI guide](docs/THREEUI.md) for usage. Pages using this component require `npm run build` (or `npm run dev` during development).

See [the Vietnamese handover](docs/MIGRATION.md) for preserved features, source-data limitations, tests, import procedure and runtime details. See PRODUCT.md and DESIGN.md for confirmed product and UI decisions.

The latest authorization and UI revision is documented in [docs/REVISION.md](docs/REVISION.md), with screenshots and test evidence. Only the owner-confirmed `admin` account has administration access. Registration always creates a customer. Imported orders require an explicit ownership mapping for customer access.

Account hardening is documented in [docs/SECURITY-HARDENING.md](docs/SECURITY-HARDENING.md): strong passwords, active account checks, session revocation, last-admin protection, optional two-factor authentication, password reset, audit logs, server pagination, encrypted backup and verified test restore. Gmail setup: [docs/GMAIL-SMTP.md](docs/GMAIL-SMTP.md). Existing sessions must sign in again; weak existing passwords require a change. Real Gmail delivery needs the owner's App Password entered locally.

php artisan test uses the separate foodfast_v2_test database. php artisan foodfast:import imports the bundled SQL only into an empty V2 database and refuses overwrites. Never point V2 at the original FootFast database.

Public registration now requires a six-digit email code before creating a customer account. Existing accounts remain unchanged. See [the verification and account test report](docs/REGISTRATION-AND-ACCOUNT-TESTS.md) for real Gmail delivery, account locking, last-admin protection and cleanup evidence.

The first owner-authorized warm palette and six-meal replacement are recorded historically in [docs/MORNING-MENU.md](docs/MORNING-MENU.md). The current state is **24 meals in six types**, a new logo and an introduction-first homepage: see [docs/BAKERY-BRAND-EXPANSION.md](docs/BAKERY-BRAND-EXPANSION.md). Accounts, orders, contacts and historical images remain intact; existing security and money-unit requirements still apply.
