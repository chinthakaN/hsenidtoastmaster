# hSenid Toastmasters Website Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A plain-PHP club website on cPanel that generates the Meeting 66-style agenda from data, with member approval, role assignment and public pages.

**Architecture:** Front controller `index.php?page=…` dispatching to small PHP handlers and views. Pure agenda logic (times, cards, warnings) lives in `app/agenda.php` with no DB access so it is unit-tested directly. PDO/MySQL for storage; print-CSS for PDF; ZipArchive for DOCX.

**Tech Stack:** PHP 8.1+, MySQL/MariaDB (InnoDB, utf8mb4), vanilla JS/CSS. No Composer.

**Spec:** `docs/superpowers/specs/2026-11-26-toastmasters-website-design.md`

## Global Constraints

- PHP 8.1+ only, no Composer, no server installs; must run from cPanel File Manager upload.
- DB: `lamoyanl_Toastmaster`, user `lamoyanl_TMS`, host `localhost`; creds only in `config.php` (git-ignored). `config.sample.php` committed with placeholders.
- Timezone `Asia/Colombo`. Times shown 12-hour "3:30 PM"; durations "mm:ss".
- Every SQL statement uses PDO prepared statements; every POST checks CSRF; every echoed value goes through `e()` (htmlspecialchars).
- Base URL auto-detected from `$_SERVER['SCRIPT_NAME']`; works in a subfolder.
- `/app`, `/install`, `/tests`, `config.php` denied by `.htaccess`.
- No Toastmasters International logo files bundled.

## Review Focus

1. Meeting with no speeches / empty template → agenda renders, speech block duration = override or 0, no division errors. (Task 2 test `test_empty_speech_block`.)
2. Agenda crossing midnight or start time missing → start defaults to `club.scheduled_start`; times wrap correctly. (Task 2 test `test_fmt_time_wraps`.)
3. Guest role holders (no user account) must count in "more than 2 roles" and self-evaluation checks by name. (Task 3 test `test_guest_overlap`.)
4. Upload of a non-image or >2 MB file to banners/QR is rejected, stored filename is random. (Task 7 test step.)
5. Pending user hitting an admin URL directly gets redirected to login, not a PHP error. (Task 4 curl check.)

---

### Task 1: Scaffold, local toolchain, test runner

**Files:**
- Create: `.gitignore`, `config.sample.php`, `.htaccess`, `tests/run.php`, `tests/lib.php`, `README.md` (install steps)
- Local only (scratchpad): portable PHP 8.3 zip and MariaDB 11 zip from official download sites.

**Interfaces:**
- Produces: `tests/lib.php` → `t(string $name, callable $fn): void`, `eq(mixed $actual, mixed $expected, string $msg=''): void`; `php tests/run.php` runs every `tests/*_test.php`, prints `PASS n / FAIL n`, exits 1 on any failure.
- Produces: `config.php` returns `['db'=>['host','name','user','pass'], 'timezone'=>'Asia/Colombo', 'debug'=>bool]`.

- [ ] Step 1: `git init` in `D:\Project\Toastmaster`; `.gitignore` lists `config.php`, `uploads/*` (keep `.gitkeep`), `*.zip`.
- [ ] Step 2: Download portable PHP (enable `pdo_mysql`, `zip`, `mbstring`, `fileinfo` in php.ini) and MariaDB to scratchpad; start MariaDB on port 3307; create DB `toast_dev`.
- [ ] Step 3: Write `tests/lib.php`, `tests/run.php` and a trivial `tests/smoke_test.php` (`eq(1+1, 2)`).
- [ ] Step 4: Run `php tests/run.php` → `PASS 1 / FAIL 0`.
- [ ] Step 5: Write local `config.php` (dev DB) and the real-host values into a separate `config.live.php` kept out of git (renamed to `config.php` in the deploy zip).
- [ ] Step 6: Commit "chore: scaffold".

### Task 2: Agenda computation

**Files:** Create `app/agenda.php`; Test `tests/agenda_test.php`

**Interfaces:**
- Item array keys: `id, parent_id|null, title, duration_sec, kind ('normal'|'speech_block'), intro_sec, override_sec|null, role_code|null, per_each_sec|null, per_each_role|null, sort_order`.
- Speech array keys: `id, speaker_key, speaker_name, pathway, level_project, title, min_minutes, max_minutes, sort_order, evaluators (list of ['key','name'])`. `*_key` = `'u:<user_id>'` or `'g:<lowercased guest name>'`.
- Produces: `compute_agenda(int $start_sec, array $items, array $speeches): array` → `['items'=>[...item + 'start_sec','duration_sec' (effective),'needed_sec'|null,'children'=>[...]], 'end_sec'=>int]`.
- Produces: `fmt_time(int $sec_from_midnight): string`, `fmt_dur(int $sec): string`, `speech_cards(int $min, int $max): array{green:int,amber:int,red:int}`.

Rules: parent with children → duration = Σ children; `speech_block` → needed = Σ(max_minutes*60 + intro_sec); effective = override_sec ?? needed; `per_each_sec` → duration = per_each_sec × count of assignments for `per_each_role` (count passed in item as `per_each_count`).

- [ ] Step 1: Tests:
  - `test_meeting66_times`: the 15-item flow from the analysis starting 15:30 → starts 3:30, 3:40, 3:50, 3:55, 3:56, 4:06 (block override 24:00), 4:30, 4:40, 4:41, 4:42, 4:52, 4:52 (30 s item displays 4:52), …; `end_sec` = 15:30 + 7170 s → `fmt_time` "5:29 PM".
  - `test_parent_sums_children`: children 1,1,8,8,1,1,4,5 min → parent 29:00 regardless of typed 32:00.
  - `test_speech_block_need`: max 6,7,7,7 + intro 120 each → needed 2100 s (35:00).
  - `test_empty_speech_block`: no speeches, no override → 0.
  - `test_cards`: `speech_cards(4,6)` → 240/300/360; `(5,7)` → 300/360/420.
  - `test_fmt_time_wraps`: `fmt_time(86400+60)` → "12:01 AM"; `fmt_time(15*3600+1800)` → "3:30 PM"; `fmt_dur(90)` → "01:30".
- [ ] Step 2: Run `php tests/run.php` → FAIL (undefined function).
- [ ] Step 3: Implement.
- [ ] Step 4: Run → all PASS.
- [ ] Step 5: Commit "feat: agenda computation".

### Task 3: Validation rules

**Files:** Modify `app/agenda.php`; Test `tests/validate_test.php`

**Interfaces:**
- Consumes `compute_agenda` output.
- Produces: `validate_meeting(array $computed, int $scheduled_end_sec, array $assignments, array $speeches, array $meeting): array` → list of `['level'=>'warning'|'error','code'=>string,'message'=>string]`. Assignment keys: `role_code, holder_key, holder_name`.
- Codes: `overrun, speech_time_short, no_evaluator, per_each_mismatch, role_missing, role_overload, self_evaluation (error), incomplete_language`.
- Required roles: `tmod, ge, timer, ah_counter, grammarian, tt_master, saa, president`.

- [ ] Step 1: Tests, one per code, using Meeting 66 data: overrun (end 5:29 > 5:00), speech_time_short (24:00 < 35:00), no_evaluator (speech 3 has none), per_each_mismatch (TT eval item per_each_count 1 vs typed 8:00 → only when override given), role_missing (no tmod), role_overload (Adisha: speaker + 2× evaluator + TT evaluator → 4 roles; counting distinct role rows), self_evaluation (speaker_key == evaluator key → level error), incomplete_language (word set, meaning empty); `test_guest_overlap` (guest "Ann" as Timer, Grammarian, Speaker → overload); `test_clean_meeting` → empty list.
- [ ] Step 2: Run → FAIL.
- [ ] Step 3: Implement.
- [ ] Step 4: Run → PASS.
- [ ] Step 5: Commit "feat: agenda validation".

### Task 4: Database, bootstrap, auth

**Files:** Create `install/schema.sql`, `install/seed.sql`, `app/bootstrap.php`, `app/db.php`, `app/auth.php`, `app/helpers.php`, `index.php`, `app/views/layout.php`, `app/pages/{login,register,logout,setup}.php`, views for each; Test `tests/auth_test.php` (pure helpers) + curl checks.

**Interfaces:**
- Schema exactly as spec §5.3 plus `login_attempts(email, failed_at)`. `seed.sql`: club row (No. 07987754, Area G4, District 82, 3:30–5:00 PM), 7 officer titles, 13 role_types with codes (`saa, president, tmod, ge, timer, ah_counter, grammarian, rr_master, is_host, tt_master, tt_evaluator, speaker, speech_evaluator`), timing_rules (table_topics 60/90/120, evaluation 120/150/180), "Standard meeting (Meeting 66)" template with corrected text.
- `db(): PDO`; `q(string $sql, array $p=[]): PDOStatement`; `e(?string): string`; `url(string $page, array $params=[]): string`; `redirect(string $page, array $params=[]): never`; `csrf_field(): string`; `csrf_check(): void`; `current_user(): ?array`; `require_login(): array`; `require_admin(): array`; `flash(string $type, string $msg)`.
- Routing: `index.php` whitelists page names → `app/pages/<page>.php`; unknown → 404 view.

- [ ] Step 1: Import schema + seed into local MariaDB → no errors.
- [ ] Step 2: Tests for `url()` with subfolder SCRIPT_NAME `/toastmasters/index.php` → `/toastmasters/index.php?page=login`.
- [ ] Step 3: Implement bootstrap/auth/pages. Rate limit: 5 failures in 15 min per email → refuse.
- [ ] Step 4: Run `php -S localhost:8080` and curl: setup creates admin then `?page=setup` returns 403; register → pending; pending login → message "awaiting approval"; pending user GET `?page=admin` → redirect to login; POST without CSRF → 400.
- [ ] Step 5: Commit "feat: db + auth".

### Task 5: Admin — users, club, officers

**Files:** `app/pages/admin.php` (dashboard), `admin_users.php`, `admin_club.php`, `admin_officers.php` + views.

- [ ] Step 1: Implement approve/reject/promote (admin can't demote themselves if last admin), club settings form, officers CRUD with `show_phone_public` checkbox and image upload for Instagram QR via `save_upload(string $field): ?string` in helpers (images png/jpg/webp only by `finfo`, ≤2 MB, random name in `uploads/`).
- [ ] Step 2: curl/browser check: approve pending user → they can log in; last admin demotion refused; upload `.php` file → rejected; 3 MB image → rejected.
- [ ] Step 3: Commit "feat: admin users/club/officers".

### Task 6: Templates and meetings

**Files:** `admin_templates.php`, `admin_meetings.php`, `admin_meeting_edit.php`, `app/meeting_repo.php`, views, `assets/js/admin.js`.

**Interfaces:**
- `meeting_repo.php`: `create_meeting_from_template(int $template_id, array $fields): int`; `load_meeting_bundle(int $id): array` → `['meeting','items','speeches','assignments','club']` in the shapes Task 2/3 consume; `save_items(int $meeting_id, array $rows)`, `save_assignments(...)`, `save_speeches(...)`.

- [ ] Step 1: Implement template item editor (add/remove/reorder, parent, kind, durations mm:ss input) and meeting editor tabs: Details, Agenda items, Roles, Speeches (0–2 evaluators, member picker or guest name), Language corner, Warnings panel (from `validate_meeting`), buttons Preview / Print / DOCX / Publish. Publish refused while any `error`.
- [ ] Step 2: Browser check: create Meeting 67 from template, enter Meeting 66 people → warnings list shows overrun, speech_time_short, no_evaluator, role_overload; self-evaluation blocks Publish.
- [ ] Step 3: Commit "feat: templates and meetings".

### Task 7: Public pages

**Files:** `home.php`, `meeting.php` (upcoming/published by id), `officers.php`, `contact.php`, views, `assets/css/site.css`.

- [ ] Step 1: Implement; officers page shows phone only when `show_phone_public=1`; meeting page shows only `published` meetings.
- [ ] Step 2: Check: draft meeting id → 404; officer with phone hidden → no number in HTML (`curl | grep`).
- [ ] Step 3: Commit "feat: public pages".

### Task 8: Print (PDF) and DOCX export

**Files:** `agenda_print.php` + `app/views/agenda_print.php` + `assets/css/print.css`; `agenda_docx.php`; `app/docx.php`; Test `tests/docx_test.php`.

**Interfaces:** `build_docx(array $bundle, array $computed): string` (returns bytes of the .docx).

- [ ] Step 1: Test: `build_docx` output opens with ZipArchive, contains `word/document.xml`, document text includes "Eau de Confidence", "3:30 PM", "Word of the Day"; XML escapes `&` in "Greetings & Fellowship".
- [ ] Step 2: Run → FAIL; implement; run → PASS.
- [ ] Step 3: Print view: two A4 pages, header band, left sidebar (date, officers, schedule, mission), agenda table with card dots, speaker table, page 2 language corner + theme image + QR, footer with venue and page numbers. Check in browser print preview: exactly 2 pages for Meeting 66 data.
- [ ] Step 4: Commit "feat: print and docx export".

### Task 9: Package for cPanel

**Files:** `build.ps1`, `README.md` (install section).

- [ ] Step 1: `build.ps1` creates `dist/toastmasters-site.zip` containing the site (no tests, docs, .git) with `config.live.php` placed as `config.php`, plus `install/`.
- [ ] Step 2: Run all tests → PASS; unzip into a clean folder, point php -S at it with a fresh DB import → setup page works.
- [ ] Step 3: README steps: upload + extract in File Manager (subfolder if public_html already has a site), import `schema.sql` then `seed.sql` in phpMyAdmin, open `/…/index.php?page=setup`, create admin, delete nothing else.
- [ ] Step 4: Commit "chore: packaging".
