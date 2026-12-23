# Login and registration

Mode: Operate. Primary target: resources/views/auth/form.blade.php. Related: public/css/account.css, public/js/registration.js, AuthController and RegistrationVerificationController.

## Direction contract

THESIS: Account entry is a compact form and a continuous registration task; email verification stays inside registration.
OWN-WORLD: Preserve Bếp Sớm's cream paper, forest type, terracotta action, local Noto Serif Display headings and Be Vietnam Pro interface text and existing bakery table image. Replace the oversized cropped product/overlay with a bounded photograph and separate plain text. Use a slim footer on these account pages.
STORY: Choose login or registration, enter account details, receive email, enter the six-digit code in the same page, then choose login after successful creation.
FIRST VIEWPORT: Two quiet columns on desktop: a 330px-high photograph and short copy beside a form of at most 500px. Registration pairs fields at wide widths; phones show only the form. A pending registration shows its masked email and code form in place of account details. The code is one paste/autofill-friendly input.
FORM: Refine the existing photographic menu world; follow the shared typography roles; no new raster assets, social login or factual claims.
FINISH: Inline field errors, password visibility, resend countdown, loading, mail/network failure, edit-details and success are functional. Reload resumes a pending verification. Original hashing, expiry, attempt limits, session binding, account role and activation rules remain. Browser and server checks are recorded in docs/account-redesign/.
