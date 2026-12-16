# Authentication, sessions and group permissions

## Current behaviour

The former CI3 authentication stored raw client addresses in `failed_logins`. Native authentication does not read that table: it uses `fg_login_attempts` with a domain-separated HMAC-IP identifier, and the obsolete raw-IP table is removed from both fresh installations and existing databases by a one-way migration.

The CI4 foundation now provides an immutable `Principal` and `IdentityService`. Its server-side session record stores only account ID, username, nickname and locale—never a password hash or email address—and regenerates/destroys the session ID on both sign-in and sign-out. It uses CI4's locked filesystem handler below `writable/session` and the `fusiongen_session` cookie, so no CI3 session or cookie is accepted and no database query is needed for session access. PHP's session garbage collection removes expired files automatically. CI4 CSRF is globally enabled and the opt-in `auth` filter is available for protected routes.

Native ACL uses `module.permission` identifiers, validated module-manifest defaults and direct grants in `acl_group_permissions`. Accounts receive grants through `acl_account_groups`; an explicit group deny wins. The `permission` route filter denies unknown or disabled permissions. The News list and detail routes already use `permission:news.view`.

`/login` and `/logout` now have native CI4 routes and a Smarty-rendered form. Submission uses CI4 `validateData()`, global CI4 CSRF protection and a persistent HMAC-IP rate limiter in `fg_login_attempts`; raw IP addresses are not stored. Its domain-separated HMAC key is derived automatically from the installer-generated private encryption key in ignored `app/Config/connections.php`, so operators do not need to create another secret. Legacy remember-me cookies are not accepted or reissued.

Optional persistent sign-in uses a random selector and 256-bit validator. Only SHA-256 hashes are stored in `fg_remember_tokens`; neither account passwords nor emulator verifiers enter the cookie or CMS database. A valid token is atomically rotated before the identity session is created. Validator mismatches revoke every persistent token for that realm/account, while password reset, password change and TOTP changes invalidate tokens through the shared account security generation. Tokens are HttpOnly, SameSite=Lax and follow the site-wide Secure-cookie setting. Expired rows and excess per-account device tokens are removed by normal login traffic, so no cronjob is required.

Password recovery and account-security notifications use the shared encrypted
`fg_mail_queue` outbox. Recovery requests perform the same queue write whether
or not an email address belongs to an account; account lookup and random token
generation happen later in the worker. Jobs are leased atomically, processed in
small request-driven batches and retried with backoff without a cron job. The
former plaintext `fg_security_notifications` outbox is removed.

The first native verifier is selected from the CMS `realms` table, not an environment variable. The shared authentication database uses the `account` CI4 database group; its credentials are configured beside the CMS connection in ignored `app/Config/connections.php`. `Authentication::$realmId` chooses the realm whose current emulator definition verifies that shared account database; zero selects the lowest realm ID. Every supported emulator has its own table, column and query mappings. Definitions with `sha_pass_hash` use the tested `SHA1(UPPER(username):UPPER(password))` verifier, modern `salt`/`verifier` definitions use native binary SRP-6, and CMaNGOS/VMaNGOS use their separately tested hexadecimal `s`/`v` SRP-6 format. There is no generic schema or password fallback.

The former "remember me" implementation stored a username and password verifier in long-lived client cookies (`fcms_username`, `fcms_password`), which is not an acceptable design. The old ACL graph also mixed account, group and role assignments. The final group-only migration preserves effective legacy grants before dropping those obsolete tables.

## Security contracts

* Use `IdentityService` with an immutable authenticated principal and CI4 session integration. Regenerate session ID after login and privilege elevation; use secure, HttpOnly, SameSite cookies and enable `Secure` in HTTPS production.
* Keep password verification in the credential contract selected by the concrete emulator definition; never downgrade hashes merely to use a generic web password package.
* Replace verifier cookies with server-stored, hashed, rotating, revocable remember-me tokens bound to an account/device and expiry. Invalidate them on password reset/credential change. **Implemented.**
* Use CI4 CSRF filter globally. Give callbacks small explicit exemptions only after signature/authentication validation and use rate limiting/idempotency.
* Model permissions as `module.slug + permission.slug`, assign grants directly to groups, and resolve effective grants through repositories. Attach `auth`, `permission:<id>`, `admin` and `moderator` CI4 filters to routes.
* Import effective legacy ACL assignments into direct group permissions before dropping the obsolete role graph. Missing or orphaned package permissions grant no runtime access.

## Required compatibility tests

Test valid/invalid login, throttle/CAPTCHA activation, logout, session regeneration, recovery token issuance/use/expiry/single-use, password update by each emulator family, remember-me rotation/revocation, anonymous/admin/moderator access, group inheritance, explicit deny/default grant behaviour, CSRF rejections and callback authorization.

## Privileged operation boundary

Administration, GM tools, payments, and configuration endpoints must retain
their CI4 filters, permission checks, and audit logging. Test successful and
denied operations whenever these boundaries change.

Native TOTP uses a password-first pending session and creates the authenticated
identity only after a valid RFC 6238 code. Enrollment and removal require the
current password and a valid code. Secrets live only in the authentication
realm's emulator account table: each emulator definition explicitly selects
`totp_secret`, `token_key`, or no support. `modules/auth/Config/Security.php`
contains the operator-owned issuer and optional emulator master secret; no TOTP
secret is copied into the CMS database or a manifest.
