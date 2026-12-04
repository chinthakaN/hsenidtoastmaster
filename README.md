# hSenid Toastmasters Club website

Plain PHP 8 + MySQL site for the club: agenda generator (print/PDF and Word), member registration with admin approval, per-meeting role assignment, and public pages.

Design: `docs/superpowers/specs/2026-11-26-toastmasters-website-design.md`

## Install on cPanel (hsenidtoastmaster.com.lk)

1. **Domain.** In cPanel → *Domains* → *Create A New Domain*, add `hsenidtoastmaster.com.lk` with its own document root, e.g. `public_html/hsenidtoastmaster`. At the `.lk` registrar, point the domain at the host's nameservers (or an A record to the server IP shown in cPanel).
2. **Upload.** cPanel → *File Manager* → open that folder → *Upload* `dist/toastmasters-site.zip` → right-click it → *Extract*. Delete the zip afterwards.
3. **Database.** cPanel → *phpMyAdmin* → select `lamoyanl_Toastmaster` → *Import* `install/schema.sql`, then `install/seed.sql`. (Check in *MySQL Databases* that user `lamoyanl_TMS` has ALL PRIVILEGES on the database.)
4. **Remove install files.** Delete the `install` folder from the server (it is also blocked by `.htaccess`).
5. **HTTPS.** cPanel → *SSL/TLS Status* → *Run AutoSSL* once the domain resolves. The site redirects to HTTPS automatically.
6. **First admin.** Open `https://hsenidtoastmaster.com.lk/` — it goes to the one-time setup page. Create the admin account. The page locks itself afterwards.
7. **Club details.** Admin → *Club settings* (venue, schedule, logo, Instagram QR) and *Officers*.
8. **PHP version.** cPanel → *MultiPHP Manager*: PHP 8.1 or newer, with the `pdo_mysql`, `zip`, `mbstring` and `fileinfo` extensions (on by default on most hosts).
9. **Updating an existing site:** upload and extract the new zip over the old files (keep `config.php` and `uploads/`), then in phpMyAdmin import any new file in `install/migrations/` once — e.g. `2026-12-04-home-slides.sql` for the home page slider.
10. **Change the database password** in cPanel → *MySQL Databases* (it was shared in a chat), then update `config.php` on the server to match.

**Upload size for home slides:** slides can be up to 5 MB, but many hosts limit uploads to 2 MB. In cPanel → *Select PHP Version* → *Options* (or *MultiPHP INI Editor*), set `upload_max_filesize` to `6M` and `post_max_size` to `8M`. If the limit is lower, the admin page says so when an image is too large.

`uploads/` must be writable by PHP (cPanel default permissions 755 are fine).

## Using it

- **New meeting:** Admin → Meetings → *Create a meeting* (copies the agenda template), then fill **Roles**, **Speeches**, **Word & phrase**.
- **Checks:** the meeting page lists problems (overrun past the scheduled end, speech time too short, missing evaluator, more than 2 roles per person, missing core roles…). Only "evaluating your own speech" blocks publishing.
- **Print / PDF:** *Print / PDF* opens the A4 agenda; use the browser's *Save as PDF* with *Background graphics* on.
- **Word:** *Word (.docx)* downloads an editable copy.
- **Publish:** makes the agenda visible on the public site.
- **Home slides:** Admin → *Home slides* manages the slider at the top of the home page: upload a photo (PNG/JPG/WEBP, up to 5 MB, best 1920 × 800), optionally add a heading, text and a button link, and optional *show from / until* dates for announcements. Drag slides to reorder, then *Save order*. When none of your slides is showing, three built-in default slides (club artwork in `assets/img/slides/`) appear instead.

## Development

- Tests: `php tests/run.php` (pure agenda logic, validation, helpers, DOCX).
- Local: copy `config.sample.php` to `config.php`, import the two SQL files into a local MySQL/MariaDB, run `php -S 127.0.0.1:8080` in this folder.
- Package: `powershell -ExecutionPolicy Bypass -File build.ps1` → `dist/toastmasters-site.zip` (uses `config.live.php`, which is not committed).
