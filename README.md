# Chairman Optics and Lens Centre

An online shop and clinic management system for an optical shop in Kumasi, Ghana.
CS442 E-Commerce final project.

Customers can buy glasses, order lenses with their prescription, book eye exams
and track their orders. Staff manage products, patients, exams, the lab, sales
and accounts in the back office.

Built with plain PHP (MVC), MySQL, HTML, CSS and JavaScript. No framework.

## Set up on your computer (XAMPP)

1. Make the project available at `http://localhost/chairmanoptics/`
   (the folder name must match `BASE_URL` in `core/core.php`).
2. In phpMyAdmin, create a database called `chairmanoptics`.
3. Import `database/chairmanoptics.sql`. It creates every table.
4. For a demo site, import `database/sample_products.sql` then
   `database/catalogue_products.sql` if the shop needs sample products.
   Import `database/seed_public_content.sql` for starter articles and
   `database/seed_demo_records.sql` for fictional staff, clinic, lab,
   accounting, and review records. Demo staff can be enabled from Staff
   Accounts after a test password is assigned. Use these records in a demo database.
5. In `core/`, copy `db_cred.sample.php` to `db_cred.php` and fill in your
   database details. Do the same for `paystack_keys`, `mail_keys` and `sms_keys`
   if you need payments, emails or SMS.
6. Open the site and log in. The starter Admin account is described at the end
   of `database/chairmanoptics.sql`; its password must be changed at first login.

The `database/update_*.sql` files are only for a database made from an older
version. A new install does not need them.

On an existing installation, import `database/update_blog_media.sql`
to enable article uploads. Configure PHP to accept uploads up to 12 MB and
allow a slightly larger POST body for the article text.

After updating an existing installation that used the chatbot, import
`database/update_remove_chatbot.sql` to remove its saved answers and questions.

## Folders

| Folder | What is in it |
|---|---|
| `views/` | The pages people see. `views/admin/` is for staff, `views/account/` for customers, `views/layout/` holds shared parts |
| `actions/` | One small file per form or button: checks the request, calls a controller, then redirects |
| `controllers/` | The rules: checks the data and decides what happens |
| `classes/` | The models. All SQL is here, always as prepared statements |
| `core/` | Settings, security, database connection, payments, email and SMS |
| `css/`, `js/` | Styles and scripts. `views/layout/styles.php` lists the stylesheets in order |
| `database/` | The full database and the update files |
| `cron/` | The daily appointment reminder script |
| `lib/` | PHPMailer and FPDF (other people's libraries, not changed) |
| `uploads/`, `error/` | Private patient files and the error log. Visitors cannot open them |

### How a request works

Example: staff add a brand.

1. The form on `views/admin/brand.php` is sent to `actions/add_brand_action.php`.
2. The action checks it is a form (`require_post`), the person's role
   (`require_staff`) and the security token (`require_csrf`).
3. `ProductController::addBrand()` checks the name.
4. `ProductClass` saves it in the database.
5. The action sets a message and goes back to the page.

## Who can do what

Everyone logs in on one page, `views/login.php`.

| Role | Main work |
|---|---|
| Customer | Shop, book appointments, track orders, write reviews |
| Admin | Everything, including staff accounts, settings and the audit trail |
| Receptionist | Products, stock, patients, appointments, orders, sales, messages |
| Optometrist | Exams, prescriptions, patients, appointments, blog |
| Lab Technician | Orders being made in the lab |
| Accountant | Payments, debtors, expenses, reports |

## Security

- Passwords are hashed, and repeated wrong passwords lock the login for a while.
- Every form carries a CSRF token, and every staff page checks the person's role.
- All SQL uses prepared statements, and text is escaped with `e()` before it is shown.
- Prices and payments are checked on the server, never taken from the browser.
- Logins, refused pages and important changes are written to the audit trail.
- `core/security.php` sends the security headers. The site is ready for HTTPS:
  see `LIVE_SITE_URL` at the top of `core/core.php`.
