# ComBaTy — PHP + MySQL version

Reorganized from the three supplied source files. The original uploads are not modified.
The original interface, text, questionnaire, status workflow and JavaScript linear-regression
calculations remain in the source. PHP now handles database access and authentication.
The shared PHP layout includes the separate screen templates so the existing instant navigation,
map refreshes, and modal functions continue to work. Navigation updates to each real PHP URL;
opening that URL directly requires the appropriate PHP session. Shared styles remain in
`assets/css/common.css`; each screen has its own stylesheet, and inline/dynamic styles are
retained where they are part of the existing behavior.

## Install locally with XAMPP

1. Extract the ZIP so that the `ComBaTy` folder is directly under `C:\xampp\htdocs\`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`. Import `ComBaTy/database/combaty.sql` into a **fresh** database.
   It creates the `combaty` database, nine supplied tables, and the supplied sample records;
   the five sample Received reports from the original JavaScript demo are also seeded.
   The original DROP DATABASE statement was intentionally removed to avoid accidental data loss.
   If a `combaty` database already exists, back it up and use a separate fresh database or migrate it;
   do not overwrite your real records. This is an installation script, not a migration.
4. Check `config/database.php`. Defaults: host `127.0.0.1`, database `combaty`, username `root`,
   blank password (local XAMPP default). If your MySQL credentials differ, edit this config or
   set the COMBATY_DB_HOST, COMBATY_DB_NAME, COMBATY_DB_USER, COMBATY_DB_PASSWORD environment variables.
5. Open `http://localhost/ComBaTy/index.php` (case-sensitive on some hosts).

## Original demo logins

| Username | Password | Role |
| --- | --- | --- |
| admin | admin123 | Administrator |
| G-staff | G-staff | Brgy Staff (Guilang-Guilang) |
| G-barangay | G-barangay | Barangay (Guilang-Guilang) |

Other original demo accounts: S-staff / S-barangay, M-staff / M-barangay,
L-staff / L-barangay, T-staff / T-barangay. Each uses its username as its demo password.
Change all demo passwords before deployment. These are intentionally local sample accounts.

## Folders

- `index.php`: login entry point
- `pages/admin/`: municipal administrator screens
- `pages/staff/`: forms and GPS screens
- `pages/barangay/`: local dashboard, reports, GIS map and notifications
- `pages/shared/profile.php`: profile
- `includes/`: common layout, sidebar, login markup and footer
- `assets/css/`: shared styles, per-screen styles and survey stylesheet
- `assets/js/app.js`: original display, navigation, mapping and regression logic
- `assets/js/serve.js`: original survey, report and login UI additions
- `assets/js/database.js`: PHP API integration
- `config/`: PHP database/session/route settings
- `api/`: authenticated database endpoints, state mapping and mutation handlers
- `database/combaty.sql`: fresh-install schema and demo data

## Notes and limits

- The app requires PHP with PDO MySQL and MySQL/MariaDB. Internet access is needed for external map
  tiles, Leaflet, and Google Fonts. GPS requires permission and a secure context (localhost or HTTPS).
- Server-side session and role checks, prepared statements, password hashes, and CSRF tokens are used.
  The API scopes household records to the staff/Barangay user's barangay. The original bulk-submit
  action is now checked for consent and a geotag as well, consistent with the individual survey rule.
- The original illustrative poverty thresholds and regression formulas are unchanged; this is not
  a validation of the poverty methodology.
- Shared state and report/household IDs can still conflict with simultaneous writes; the API
  rejects a duplicate insert instead of silently overwriting it. Refresh and retry after a conflict.
- The source contains dynamic HTML rendering and the project is a local development version.
  Review all access policies, privacy/consent workflows, input/output escaping, password strength,
  rate limits, and deployment settings before using real household data or publishing online.
- Actual MySQL/MariaDB execution was not possible in the creation environment (PDO MySQL
  driver and database server unavailable); import and test all workflows in XAMPP before use.
