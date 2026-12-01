# Chemical Inventory - standalone build (runs on localhost, no NARA platform needed)

This is the same application as the platform drop-in, with small stand-ins for the platform's login / database / audit classes
(`Config/standalone/platform.php`) and a bundled copy of Bootstrap, icons and Font Awesome (`public/vendor/`).
For the real platform use the platform integration package instead.

## Run it (Windows + XAMPP)
1. Start **MySQL** in the XAMPP Control Panel.
2. phpMyAdmin -> **Import** -> `database/local_setup_with_demo.sql` (first time only; use `local_setup.sql` for an empty database).
3. Double-click **`run-local.bat`**  (macOS/Linux: `./run-local.sh`).
4. Open http://localhost:8080/ and pick a role.

Needs PHP 8.1+ with `mysqli` and `mbstring` (both on in XAMPP). Database defaults: `127.0.0.1`, user `root`, no password, database
`chemical_inventory` - change them in `Config/config.php` or with `CHEM_INV_DB`, `CHEM_INV_DB_USER`, `CHEM_INV_DB_PASS`, `CHEM_INV_DB_HOST`.

## "The database is out of date" / "An internal error occurred"
You imported an older setup file (before chemical codes, Issued By/To), so the database lacks newer columns. Two ways out:
* **Keep your data:** open `database/migrations/2026-10-chemical-codes-and-issue-fields.sql`, edit the abbreviation list at the top (STEP 0),
  and import it once in phpMyAdmin (database `chemical_inventory` selected) - or `mysql -u root < database/migrations/2026-10-chemical-codes-and-issue-fields.sql`.
* **Start over (loses data):** drop the `chemical_inventory` database and import `database/local_setup_with_demo.sql` again.
The exact reason is always printed in the black PHP window opened by `run-local.bat`.

## Look & feel
The pages use the same design as the LIMS (Poppins, navy buttons, outlined badges, navy form headers). The Poppins font files are bundled in
`public/vendor/fonts` (SIL Open Font License), so it looks the same offline.

## Roles (dev sign-in page)
Admin / LabManager: everything. LabTechnician / Scientist: receive + usage + issue. Receptionist: view only.
The sign-in page exists only while `INVENTORY_DEV_LOGIN=1` (set by the two launch scripts) - never expose this build on a network.

## Differences from the platform build
* No real login: `/dev-login` fakes the session. No staff directory: "Issued By" / "Received By" are the signed-in user, "Issued To" is typed.
* Audit trail goes to the `audit_logs` table here (platform: `identity_db.audit_log`).

## Security
What protects the app (all of it is invisible in normal use - same pages, same behaviour):
* **Sign-in + session:** every page and every API call needs a signed-in session for the *inventory* system; idle timeout (30 min), session id
  renewed every 5 min, IP-change check, session ids accepted only from the cookie (`use_strict_mode`), HttpOnly + SameSite cookie (Secure on HTTPS).
* **Roles:** page level (`Middleware/access-control.php`) **and** API level (`inventoryApiRequireLevel` in each controller) - view / write / manage.
* **CSRF:** every POST needs the session token (compared with `hash_equals`; a non-string token is rejected).
* **Rate limit:** 300 requests / 60 s per user + IP (`security.rate_limit` in `Config/config.php`), answered with HTTP 429. Fails open if the temp folder is unusable.
* **Headers:** Content-Security-Policy (scripts only from this site or with the page's nonce, no plugins, no framing, forms post to self), `X-Frame-Options`,
  `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS; API answers are `no-store`.
* **Files:** `.htaccess` (Apache) and the dev router only serve `Controllers/*Controller.php` and `public/` assets - `Config`, `Models`, `Views`, `database/*.sql`,
  `README`, `tests` ... are never reachable from a URL. PHP errors are logged, never printed into pages.
* **Input:** prepared statements everywhere, output escaped, `?page=` always handled as a plain string.
* **Audit / logging:** data changes go to `audit_logs`; denied access, missing login, wrong system, CSRF failures, forbidden actions and rate-limit hits are written to
  the PHP log as `[inventory-security] <event> {json}` (in the black PHP window with `run-local`).
* **Dev sign-in:** `/dev-login` only works from localhost, only with `INVENTORY_DEV_LOGIN=1`, accepts only the five known roles (anything else becomes Receptionist)
  and issues a fresh session id. Still: never expose this standalone build on a network - it has no real login.

## Tests
    mysql -u root -e "CREATE DATABASE chemical_inventory_test"   # then import local_setup.sql with the database name changed to chemical_inventory_test
    CHEM_INV_DB=chemical_inventory_test php tests/smoke.php                    # 70 business-rule checks
    CHEM_INV_DB=chemical_inventory_test php tests/code-concurrency.php 10 8    # chemical codes stay unique under parallel receipts
    php tests/security.php                                                     # 29 security checks (no database needed)
