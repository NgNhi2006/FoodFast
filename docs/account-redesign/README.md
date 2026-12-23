# Account forms and inline registration verification

Request: simplify and improve login/registration, and enter the email code directly in registration rather than a separate page.

The shared form now uses a bounded table photograph, restrained two-column composition, consistent labels, inline errors, password controls and a slim footer. Phones show the form without the image. The existing brand/brand-hero.webp is reused with its original brand-image provenance; no new images were generated.

Registration submits JSON when JavaScript is available: send -> code entry -> inline success, without leaving the URL. The initial password fields are cleared after the email has been sent, including fields revealed as text. Details may be edited without a navigation. Resend uses the server's remaining cooldown and preserves the previous code after a delivery failure. Editing query parameters are cleared after a new send so refresh resumes verification. Normal form POSTs return to the registration page, and old verification GETs redirect there. Legacy login.php/dangki.php render the same account layout. No browser storage.

The account is still created only after a correct, unexpired, session-bound code. Existing password/code hashing, expiry, attempt limits, resend throttling, unique-name protection, customer role and activation are preserved. Successful verification refreshes the client CSRF token after session regeneration. Pending-page responses use no-store. Mail transport is unchanged.

Validation: RegistrationVerificationTest passed (10 tests, 189 assertions), covering native and JSON flows, resuming/editing, legacy views, secret omission, real generated-code matching, wrong codes, expiry, resend, delivery failure and username claims. Three relevant authentication/role regression tests passed (3 tests, 55 assertions). Mail is captured by the array transport in the isolated test database with transaction rollback; no customer registration or live email was created for these checks.

Browser fixtures passed at 1440, 1024, 768, 390 and 320px: login/register layouts, password mismatch, inline field errors, mail errors, duplicate-send blocking, same-page code entry, clearing revealed passwords, resend countdown/failure, wrong/correct code handling, CSRF refresh, editing and uncertain network recovery. Browser POST transport is mocked; actual controller behavior is covered separately above. Screenshots are synthetic workflow previews. Script: work/review-account-redesign.cjs. Results: checks.json and login/register/code/success PNGs in this directory.
