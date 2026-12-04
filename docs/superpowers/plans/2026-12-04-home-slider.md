# Home Page Slider Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A full-width, admin-managed image slider (photos + announcements) replacing the home page banner.

**Architecture:** New `home_slides` table; pure functions in `app/slides.php` (validation, "showing today" rule, status); admin page `admin_slides` (list/add/edit/delete/reorder) following the `admin_club` upload pattern; home view renders `_slider.php` partial driven by a small vanilla JS controller in `site.js` and CSS in `site.css`.

**Tech Stack:** PHP 8.1+ (plain, no Composer), MySQL/MariaDB via existing `q*()` helpers, vanilla CSS/JS. Tests: `php tests/run.php` with `t()/eq()/ok()` from `tests/lib.php`.

**Spec:** `docs/superpowers/specs/2026-12-04-home-slider-design.md`

## Global Constraints
- No third-party libraries or CDNs.
- Slide images: PNG/JPG/WEBP only, **max 5 MB**; recommended 1920×800 landscape (shown as hint text).
- Field limits: heading ≤120, body ≤300, button_label ≤40 chars; `button_url` must pass `is_http_url()`; button label and link must be both set or both empty.
- Auto-advance **6 s**; pause on hover/focus; `prefers-reduced-motion` → no zoom, no auto-advance.
- Every POST form includes `csrf_field()` (index.php already calls `csrf_check()`); every output through `e()`.
- No slides showing → existing `.hero` banner unchanged.
- Times use the site timezone `Asia/Colombo` (`date('Y-m-d')`).

## Review Focus
- `show_from` later than `show_until` → form error "The end date must be on or after the start date.", nothing saved. (Task 1 test)
- Slide with dates but `is_active = 0` → never shown; status `hidden`. (Task 1 test)
- Show-until date equal to today → still shown today (inclusive). (Task 1 test)
- Editing a slide without choosing a new image keeps the old image; replacing deletes the old file only after the DB update succeeds. (Task 2 manual check)
- Exactly one showing slide → no arrows, dots or auto-advance; zero → plain banner. (Task 3 manual check)

---

### Task 1: Data and slide rules

**Files:**
- Create: `app/slides.php`, `install/migrations/2026-12-04-home-slides.sql`, `tests/slides_test.php`
- Modify: `install/schema.sql` (append `home_slides`), `app/bootstrap.php` (require `slides.php`), `app/helpers.php` (`save_upload` gets allowed-types param)

**Interfaces:**
- Produces:
  - `slide_errors(array $in): array` — `$in` keys `heading, body, button_label, button_url, show_from, show_until` (strings, '' = empty); returns list of messages.
  - `slide_is_showing(array $s, string $today): bool` — `$s` has `is_active` (int|string), `show_from`, `show_until` (?string Y-m-d).
  - `slide_status(array $s, string $today): string` — one of `showing|scheduled|expired|hidden`.
  - `showing_slides(): array` — rows from DB, ordered `sort_order, id`, filtered by `slide_is_showing($s, date('Y-m-d'))`.
  - `save_upload(string $field, int $maxBytes = 2*1024*1024, array $allowed = ['png','jpg','webp','gif']): ?string`
  - `delete_upload(?string $name): void` — unlinks `uploads/$name` if `basename($name) === $name` and file exists.

- [ ] **Step 1: Table.** `home_slides`: `id INT UNSIGNED AI PK, image VARCHAR(100) NOT NULL, heading VARCHAR(120) NULL, body VARCHAR(300) NULL, button_label VARCHAR(40) NULL, button_url VARCHAR(255) NULL, sort_order INT NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1, show_from DATE NULL, show_until DATE NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, InnoDB utf8mb4_unicode_ci, `CREATE TABLE IF NOT EXISTS`. Same statement in schema.sql and the migration file.

- [ ] **Step 2: Failing tests** in `tests/slides_test.php` (require `../app/helpers.php` if not loaded and `../app/slides.php`):
```php
$base = ['heading'=>'','body'=>'','button_label'=>'','button_url'=>'','show_from'=>'','show_until'=>''];
t('slide_errors_ok_empty', fn() => eq(slide_errors($base), []));
t('slide_errors_heading_long', fn() => eq(count(slide_errors(['heading'=>str_repeat('a',121)]+$base)), 1));
t('slide_errors_body_long', fn() => eq(count(slide_errors(['body'=>str_repeat('a',301)]+$base)), 1));
t('slide_errors_bad_url', fn() => ok(in_array('Links must start with http:// or https://.', slide_errors(['button_label'=>'Go','button_url'=>'javascript:alert(1)']+$base), true)));
t('slide_errors_label_without_url', fn() => ok(in_array('Give the button both a label and a link, or neither.', slide_errors(['button_label'=>'Go']+$base), true)));
t('slide_errors_dates_reversed', fn() => ok(in_array('The end date must be on or after the start date.', slide_errors(['show_from'=>'2026-12-10','show_until'=>'2026-12-01']+$base), true)));
t('slide_errors_bad_date', fn() => ok(in_array('Enter dates as YYYY-MM-DD.', slide_errors(['show_from'=>'2026-02-31']+$base), true)));
$s = fn($a, $f = null, $u = null) => ['is_active'=>$a, 'show_from'=>$f, 'show_until'=>$u];
t('showing_no_dates', fn() => eq(slide_is_showing($s(1), '2026-12-04'), true));
t('showing_until_today_inclusive', fn() => eq(slide_is_showing($s(1, null, '2026-12-04'), '2026-12-04'), true));
t('showing_inactive', fn() => eq(slide_is_showing($s(0), '2026-12-04'), false));
t('status_values', function () use ($s) {
    eq(slide_status($s(1, '2026-12-05'), '2026-12-04'), 'scheduled');
    eq(slide_status($s(1, null, '2026-12-03'), '2026-12-04'), 'expired');
    eq(slide_status($s(0, null, '2026-12-03'), '2026-12-04'), 'hidden');
    eq(slide_status($s('1'), '2026-12-04'), 'showing');
});
```
- [ ] **Step 3:** Run `php tests/run.php` → FAIL (undefined function `slide_errors`).
- [ ] **Step 4: Implement** `app/slides.php` per Interfaces. Dates validated with `DateTime::createFromFormat('!Y-m-d', $d)` and round-trip format check. Length checks with `mb_strlen`. `slide_status`: inactive → hidden; before from → scheduled; after until → expired; else showing. Add `$allowed` to `save_upload` (map mime→ext, reject ext not in `$allowed`; error text lists the allowed types in upper case, e.g. "Only PNG, JPG or WEBP images can be uploaded."; size message uses `$maxBytes` in MB). Add `delete_upload`.
- [ ] **Step 5:** Run `php tests/run.php` → all PASS (25 existing + 11 new = 36).
- [ ] **Step 6: Commit** `feat: home slides table and rules`.

### Task 2: Admin "Home slides" page

**Files:**
- Create: `app/pages/admin_slides.php`, `app/views/admin_slides.php`
- Modify: `index.php` (add `admin_slides` to `PAGES`), `app/views/admin_layout.php` (menu link `'admin_slides' => 'Home slides'` after Club settings), `assets/js/site.js` (drag reorder), `assets/css/site.css` (admin slide list styles)

**Interfaces:**
- Consumes: `slide_errors`, `slide_status`, `save_upload(..., 5*1024*1024, ['png','jpg','webp'])`, `delete_upload` from Task 1.
- Produces: POST actions on `index.php?page=admin_slides`, field `action` ∈ `save|delete|toggle|order|move`:
  - `save`: `id` (0 = new), `heading, body, button_label, button_url, show_from, show_until, is_active`, file `image` (required when new).
  - `delete`: `id` → delete row then `delete_upload(image)`.
  - `toggle`: `id` → flip `is_active`.
  - `order`: `ids[]` in new order → `sort_order` = index × 10.
  - `move`: `id`, `dir` ∈ `up|down` → swap with neighbour.
  - GET `edit=<id>` opens the form pre-filled; unknown id → `not_found()`.

- [ ] **Step 1: Page logic** in `app/pages/admin_slides.php`: `require_admin()`; new slide gets `sort_order = MAX+10`; replacing an image calls `delete_upload(old)` after the UPDATE; on validation error the just-uploaded file is deleted and the form re-renders with errors and entered values; success → `flash('success', …)` + `redirect('admin_slides')`. Messages: "Slide added.", "Slide saved.", "Slide deleted.", "Order saved.", "Choose an image for the new slide."
- [ ] **Step 2: View**: list as cards (thumbnail, heading or "(photo only)", status badge from `slide_status`, dates, Edit / Show-Hide / ↑ / ↓ / Delete with `data-confirm="Delete this slide?"`), `<ul data-sortable>` with `draggable="true"` items carrying `data-id`; "Save order" form posting `ids[]`. Add/edit form with `enctype="multipart/form-data"`, `accept="image/png,image/jpeg,image/webp"`, hint "PNG, JPG or WEBP, up to 5 MB. Best size: 1920 × 800 (landscape).", current image preview when editing.
- [ ] **Step 3: JS**: in `site.js`, `[data-sortable]` HTML5 drag-and-drop reorders `<li>`s and rewrites the hidden `ids[]` inputs of the "Save order" form.
- [ ] **Step 4: Verify locally** (portable PHP + MariaDB, migration imported): add 3 slides (one photo-only, one with button, one with `show_until` yesterday), see statuses showing/showing/expired; edit without new image keeps image; replace image removes old file from `uploads/`; drag + Save order persists; ↑/↓ work; delete removes row and file; a `.php` file and a 6 MB image are refused; member account → 403.
- [ ] **Step 5:** `php tests/run.php` → all PASS.
- [ ] **Step 6: Commit** `feat: admin home slides page`.

### Task 3: Home page slider

**Files:**
- Create: `app/views/_slider.php`
- Modify: `app/pages/home.php` (pass `'slides' => showing_slides()`), `app/views/home.php` (if `$slides` render `_slider.php` instead of `.hero`), `assets/css/site.css`, `assets/js/site.js`

**Interfaces:**
- Consumes: `showing_slides()`, `upload_url()`, `$club`, `$bundle` (for the existing two buttons).
- Produces: markup `<section class="slider" data-slider aria-roledescription="carousel" aria-label="Club highlights">` with `.slide` children (`aria-roledescription="slide"`, `aria-label="n of N"`), `.slide-img` `<img>` (first `loading="eager" fetchpriority="high"`, rest `loading="lazy"`, `alt` = heading or club name), caption `.slide-caption` (frosted glass: `backdrop-filter: blur(...)` with solid fallback), controls `.slider-prev/.slider-next` buttons, `.slider-dots` buttons each containing a `<span>` progress bar.

- [ ] **Step 1: Partial** `_slider.php`: slide with heading → heading `<h2>` (first slide `<h1>`), body `<p>`, button `<a class="btn">` when set; slide without heading → club name, about text and the two existing buttons. Controls and dots only when `count($slides) > 1`.
- [ ] **Step 2: CSS**: height `clamp(320px, 52vw, 560px)`, rounded 14px, image `object-fit: cover`; cross-fade (opacity .9s) + Ken Burns (`scale 1 → 1.08` over 7s on `.is-active`); dark gradient overlay for caption contrast; dot progress bar animates width 0→100% over 6s while playing, frozen when paused; mobile ≤640px: caption full-width at bottom, arrows hidden (swipe instead); `@media (prefers-reduced-motion: reduce)` disables zoom and transitions.
- [ ] **Step 3: JS** controller in `site.js` for each `[data-slider]`: `go(i)`, next/prev, 6000 ms timer, pause on `mouseenter`/`focusin`, resume on `mouseleave`/`focusout`, pause when `document.hidden`, ←/→ keys when slider focused, touch swipe (>40px horizontal), no timer when reduced motion or one slide; toggles `.is-active` and `aria-hidden`/`inert` on inactive slides; dots `aria-current`.
- [ ] **Step 4: Verify in browser** (local): 0 slides → old banner; 1 slide → no controls, no auto-advance; 3 slides → auto-advance 6s, hover pauses, dots/arrows/keys/swipe (DevTools touch) work, caption readable on a bright photo, Lighthouse/DevTools shows only first image loaded initially; reduced-motion emulation → static; mobile width 375px looks right.
- [ ] **Step 5:** `php tests/run.php` → all PASS.
- [ ] **Step 6: Commit** `feat: home page slider`.

### Task 4: Package and docs

**Files:**
- Modify: `README.md` (Install step: import `install/migrations/2026-12-04-home-slides.sql` once on existing sites; Using it: "Home slides")

- [ ] **Step 1:** README updates as above.
- [ ] **Step 2:** `powershell -ExecutionPolicy Bypass -File build.ps1` → "Built …toastmasters-site.zip"; `unzip -l` lists `app/slides.php`, `app/pages/admin_slides.php`, `install/migrations/2026-12-04-home-slides.sql`.
- [ ] **Step 3: Commit** `docs: home slides install notes`.
