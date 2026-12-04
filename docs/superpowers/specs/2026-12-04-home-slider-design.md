# Home page slider — design

Date: 2026-12-04 · Status: awaiting approval

## Why
The home page opens with a plain maroon banner. The club wants a modern, eye-catching opening that shows **club photos** (what a meeting feels like) and **announcements** (contests, next meeting, calls for members), managed by admins without touching code.

## Goals
- Full-width slider replacing the hero banner on the home page.
- Admins manage slides on a new page: **Admin → Home slides**.
- Each slide: image (required); heading, text, button label + link (optional).
- Announcements can expire on their own ("show from / until" dates).

## Non-goals
- No video slides, no per-slide animation choices, no third-party slider library.
- No automatic image resizing on the server (the host's `gd` extension is off; admins upload sized images).

## Anti-goals
- A slow home page: images must lazy-load after the first one.
- Motion that ignores "reduce motion" settings or traps keyboard users.
- An empty/broken top of page when there are no slides.

## Approaches considered
- **A. Full-width hero slider replacing the banner** — chosen. Biggest visual upgrade; ~150 lines of own JS/CSS.
- B. Keep banner, small 3D card carousel below — less striking, photos stay small.
- C. Swiper library from a CDN — first external dependency; against the site's no-dependency build.

## Design
**Data** — new table `home_slides`: `id`, `image` (file name in `uploads/`), `heading` (≤120), `body` (≤300), `button_label` (≤40), `button_url` (http/https only, via `is_http_url`), `sort_order`, `is_active`, `show_from` DATE NULL, `show_until` DATE NULL, `created_at`. Added to `install/schema.sql` and shipped as `install/migrations/2026-12-04-home-slides.sql` for the live database (import once in phpMyAdmin).

**Admin page** (`admin_slides`, admin only, CSRF as everywhere):
- List of slides as thumbnails with heading, active switch, dates and status (showing / scheduled / expired / hidden).
- Add/edit form: image upload (PNG/JPG/WEBP, **up to 5 MB**, recommended 1920×800 landscape), heading, text, button label + link, dates, active.
- Order by drag-and-drop with a "Save order" button; up/down buttons as the keyboard and no-JS fallback.
- Delete removes the slide and its image file. Replacing an image deletes the old file.
- Menu entry "Home slides" in the admin side menu.

**Home page**:
- Shows active slides where today is within the optional dates, in `sort_order`.
- Cross-fade with slow zoom ("Ken Burns"), 6 s per slide, pause on hover/focus, progress-bar dots, prev/next arrows, swipe on touch, left/right keys.
- Caption on a frosted-glass panel; slides without a heading show the club name, the description and the existing two buttons.
- `prefers-reduced-motion`: no zoom, no auto-advance.
- First image loads eagerly, the rest lazily. One slide → no arrows/dots/auto-advance.
- No slides → the current banner, unchanged.

**Tests**: `php tests/run.php` gets tests for the "is this slide showing today" rule and slide input validation.

**Deploy**: rebuild zip (`build.ps1`), upload + extract over the site, import the migration SQL once.

## Left to the builder
Exact colours/blur/shadows within the existing maroon/navy palette, caption placement on mobile, and file layout of the new view partial.
