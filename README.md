# skyv2

Rewrite of the Sky application (customers, packages, quotations, contracts and invoices) on
**Laravel 13 · Vue 3 · Inertia · PrimeVue 4 · Tailwind 4**.

No Laravel starter kit or Blade UI components are used. The login, forgot/reset password, profile,
toasts and all emails are built by hand (PrimeVue on the front end, plain table-based HTML for email).

## Requirements
PHP 8.3+, Composer, Node 20+, a database (SQLite by default, MySQL/MariaDB recommended for production),
and Chrome/Chromium for PDF generation.

## Install
```bash
bash setup.sh
```
The script downloads the official Laravel skeleton *around* these files (your files are never overwritten),
installs the PHP/JS packages, runs the migrations and seeder and builds the assets.
On Windows use WSL or Git Bash, or run the steps in `setup.sh` by hand.

Then:
```bash
composer run dev        # or: php artisan serve  +  npm run dev
```
Seeded account: **kokonacci@gmail.com** (Anton Phan, Super Admin) / `12345678` — change it after the first login (Profile → Change password).

> **PrimeVue version:** skyv2 is written for PrimeVue **4.x** (MIT, no license key). PrimeVue 5 is licensed
> (PrimeUI Community/Commercial license key) and shows an “invalid license” notice without one, so `setup.sh` pins 4.5.4.

## Configure (.env)
* **Database** – set `DB_CONNECTION=mysql` and the `DB_*` values, then `php artisan migrate --seed`.
* **Mail** – set `MAIL_*` (SMTP). Used for password reset, user invitations and sending invoices/quotations.
* **Company** – `COMPANY_*` values appear on PDFs and emails (defaults come from the old app).
* **PDF** – needs Node + Chrome on the server (`setup.sh` runs `npx puppeteer browsers install chrome-headless-shell`). If auto-detection fails set `BROWSERSHOT_NODE`, `BROWSERSHOT_NPM`, `BROWSERSHOT_CHROME`
  (e.g. `/usr/bin/google-chrome`); on Docker/root also `BROWSERSHOT_NO_SANDBOX=true`.
* Invitation and reset links are valid for 72 hours (patched in `config/auth.php` by `setup.sh`).

## What changed from the old app
| Area | Old | skyv2 |
|---|---|---|
| Stack | Laravel 10, Livewire 2, Materialize | Laravel 13, Inertia + Vue 3, PrimeVue |
| Documents | one DB row per line item, grouped by `number` | header + items tables (invoices, quotations, contracts) |
| Numbering | `max(number)+1` (race-prone) | atomic `sequences` table; display numbers keep the old format (`INV2611xx`, `QUO…`, `C/2611/xx`) |
| Totals | tax grossed-up, rounded to 1,000 | **same rule**, implemented once on the server and mirrored in the UI |
| Editor | Quill | TipTap: text colour, highlight, font family & size, tables, lists, alignment, links |
| Rich text | stored raw | sanitised with an allow-list on save |
| Auth | register + email verification | no register; Super Admin invites users, who set their own password by email |
| Email/PDF | GET routes with side effects, hard-coded paths | POST actions, paths and company data in `.env` |

Roles: **Super Admin** (everything + Users + Import) and **Admin** (day-to-day work).

## Import the old database
1. Export the old database as a `.sql` file (phpMyAdmin “Export” or `mysqldump`).
2. Sign in as Super Admin → **Import database** → upload → **Analyse file** (nothing is changed yet).
3. Review the counts and warnings, type `REPLACE`, confirm.

The import converts the old one-row-per-item records into the new structure, keeps customer/package IDs and document numbers,
links invoices to their contracts, and runs in a single transaction (all or nothing). It **replaces** customers, packages and
documents. Users are imported only if you tick the option (existing emails are skipped; old password hashes keep working).
Contract PDFs are not inside a SQL dump — copy the old `storage/app/pdfs/*` files to `storage/app/private/contracts/`.
Large dumps: raise `upload_max_filesize` / `post_max_size` in `php.ini` (the app accepts up to 100 MB).

## Structure
```
app/Http/Controllers/       Auth/*, Admin/{User,Import}, DocumentController (+ Invoice/Quotation/Contract)
app/Services/               PdfService, Import/{SqlDumpReader,LegacyImporter}
app/Support/HtmlSanitizer   allow-list sanitiser for editor HTML
app/Mail/                   PasswordResetMail, UserInviteMail, DocumentMail
resources/js/Pages/         Auth, Dashboard, Customers, Packages, Documents (shared by the 3 types), Users, Admin/Import, Profile
resources/js/Components/    RichEditor (TipTap), FormField, PageHeader, StatusTag
resources/views/            app.blade.php (Inertia root), pdf/*, emails/*
```
