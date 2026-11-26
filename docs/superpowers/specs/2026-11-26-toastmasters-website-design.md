# hSenid Toastmasters Club Website — Design

Date: 2026-11-26
Source analysis: `hSenid Toastmasters Club Website – Agenda Analysis & Low-Level Design.docx`

## 1. Intent

The club's meeting agenda is hand-built in Word from floating text boxes (Meeting 66 is the reference). It is slow to edit and carries arithmetic and wording errors. The website replaces it: officers enter a meeting once, the site computes every time, checks the agenda for the known mistakes and prints it in the Meeting 66 layout. The same site gives the club public pages and a member sign-up with admin approval.

Success: an officer can produce the next meeting's agenda in under 15 minutes without opening Word, and the printed result looks like Meeting 66 with the errors gone.

## 2. Goals / non-goals / anti-goals

Goals (v1)
- Agenda generator: create meeting from a template, assign role holders, auto-compute times, export PDF (print) and DOCX.
- Registration with admin approval; no login until approved.
- Per-meeting role assignment for the 13 role types.
- Public pages: Home, Upcoming meeting, Officers, Contact.
- Validation warnings for the 10 issues found in Meeting 66.

Non-goals (v1): dues payment, Pathways/Base Camp sync, mobile app, email sending (approval is done on-screen; members are told offline), multi-club support.

Anti-goals: anything that needs server installs, Composer, Node or SSH; anything a club volunteer cannot maintain through cPanel File Manager. Publishing members' phone numbers without consent.

## 3. Constraints

- Hosting: cPanel shared hosting (`ethan.nodebuckethost.com`), PHP 8.x, MySQL/MariaDB, Apache with `.htaccess`.
- Database: `lamoyanl_Toastmaster`, user `lamoyanl_TMS`, host `localhost`. Credentials live only in `config.php` (git-ignored); `config.sample.php` is committed.
- Deploy: Claude cannot reach cPanel. Deliverable is a zip of the site + `install/schema.sql` + `install/seed.sql`; the user uploads via File Manager and imports via phpMyAdmin.
- No local PHP/MySQL on the dev machine; the builder may download portable PHP and MariaDB into the scratchpad to test.

## 4. Approaches considered

| Approach | Trade-off | Decision |
|---|---|---|
| Plain PHP 8 + MySQL (PDO), no framework | Uploads as one folder, runs on any cPanel, editable by a volunteer; auth/forms hand-written | **Chosen by user** |
| Laravel | Built-in auth/migrations, but ~50 MB vendor upload, document-root changes, harder to maintain | Rejected |
| Node.js via cPanel app | Only if the host offers it; process can be restarted by host | Rejected |

## 5. Design

### 5.1 Structure

```
/ (public_html or a subfolder)
  index.php            front controller: ?page=… routing
  config.php           DB creds, base URL, timezone (Asia/Colombo) — not in git
  .htaccess            deny access to /app, /install, config.php; pretty URLs optional
  app/
    db.php             PDO (utf8mb4, exceptions, prepared statements only)
    auth.php           session, login, roles, CSRF
    agenda.php         time computation + validation rules
    docx.php           DOCX writer (ZipArchive + WordprocessingML)
    views/             one PHP template per page, shared layout
  assets/css, assets/js, assets/img
  uploads/             theme banners/images (images only, size-limited, renamed)
  install/schema.sql, install/seed.sql
```

### 5.2 Users and permissions

- `users`: name, email (unique), phone, password_hash, role (`admin` | `member`), status (`pending` | `approved` | `rejected`), created_at.
- Registration creates `pending`. Login refuses pending/rejected with a clear message.
- First admin: `seed.sql` does not hold a password; on first visit with no admin present, `?page=setup` lets the visitor create the admin account, then locks itself forever.
- Admin: approve/reject users, promote to admin, manage club info, officers, templates, meetings, role assignments.
- Member: view meetings and their own role assignments (read-only in v1).
- Security: `password_hash`/`password_verify`, CSRF token on every POST, session cookie HttpOnly + Secure + SameSite=Lax, session id regenerated on login, output escaped with `htmlspecialchars`, login rate-limit (5 failures → 15 min lock per email).

### 5.3 Data model (MySQL, InnoDB, utf8mb4)

- `club` (single row): name, club_no (07987754), area (G4), district (82), mission, meeting_schedule text ("Every … 3:30–5:00 PM"), scheduled_start, scheduled_end, venue_address, attendance_note, website_url, instagram_url, instagram_qr_image, contact_email.
- `club_officers`: title (President, VP Education, VP Membership, VP PR, Secretary, Treasurer, SAA), user_id nullable, display_name, phone, show_phone_public (default 0), sort_order.
- `role_types`: code, name, allows_multiple (e.g. speaker, speech evaluator, TT evaluator). Seeded with the 13 roles.
- `timing_rules`: segment (`table_topics`, `evaluation`), green, amber, red (seconds). Speeches derive cards from their own time range.
- `agenda_templates`, `template_items`: title, duration_sec, parent_id, sort_order, role_type_id nullable (whose name prints in the role column), is_speech_block flag, is_card_segment. Seeded with the Meeting 66 flow (corrected text).
- `meetings`: number, date, start_time, type (Regular/Themed/…), theme, banner_image, venue (defaults from club), online_allowed, word_of_day/part_of_speech/meaning/example, phrase_of_day/type/meaning/example1/example2, status (`draft` | `published`).
- `meeting_items`: copied from the template on creation, then editable per meeting (same columns as template_items + meeting_id). Order and durations editable; add/remove items.
- `role_assignments`: meeting_id, role_type_id, user_id nullable, guest_name nullable (non-member role holders), meeting_item_id nullable.
- `speeches`: meeting_id, speaker (user_id or guest_name), pathway, level_project (e.g. "L1 P4"), title, min_minutes, max_minutes, sort_order.
- `speech_evaluators`: speech_id, evaluator (user_id or guest_name); 0–2 per speech.

### 5.4 Agenda computation (app/agenda.php)

- All durations in seconds. Item start = meeting start + sum of preceding top-level durations.
- A parent with children: duration = sum of children (never typed). Sub-items get their own start times.
- The prepared-speech block duration = Σ(speech max_minutes) + intro allowance per speech (default 2:00 as in the analysis, configurable on the block), unless the officer overrides it; an override below the computed need triggers a warning.
- Display: 12-hour with AM/PM ("3:30 PM"); durations "mm:ss". Seconds are kept internally; displayed start times round down to the minute, so 30-second items never cause drift.
- Speech cards: green = min, amber = (min+max)/2, red = max (4–6 → 4:00/5:00/6:00).

### 5.5 Validation warnings (shown on meeting edit + before publish; warnings never block)

1. Computed end later than `club.scheduled_end`.
2. Speech block allocated less than the computed need.
3. A speech has no evaluator.
4. Number of TT evaluators/speech evaluators doesn't match the per-each durations in the agenda.
5. Required role unassigned (TMOD, GE, Timer, Ah-Counter, Grammarian, TT Master, SAA, President).
6. Person holding more than 2 roles in the meeting.
7. Person evaluating their own speech (this one is an error and blocks publish).
8. Empty agenda item title or missing word/phrase meaning when filled in partly.

### 5.6 Pages

Public: Home (club intro, next meeting card, mission), Upcoming meeting (published agenda view), Officers (title + name; phone only when `show_phone_public`), Contact (venue, schedule, email, Instagram), Login, Register.

Admin: Dashboard (pending approvals count, next meeting, warnings), Users (approve/reject/promote), Club settings, Officers, Templates, Meetings (list → edit: details, items, roles, speeches, language corner, warnings panel, Preview / Print / DOCX / Publish).

### 5.7 Exports

- **PDF:** `?page=agenda-print&id=…` renders a two-page A4 HTML version of the Meeting 66 layout (header band, left sidebar, agenda table, speaker table, page-2 language corner, theme image, Instagram QR, footer with venue). CSS `@page { size: A4; margin: … }`; the officer uses the browser's Save as PDF. No server PDF library.
- **DOCX:** `app/docx.php` builds a real Word document with ZipArchive: same content as tables (sidebar as a two-column table, not floating text boxes), so it stays editable. Visual fidelity close to, not identical to, the print view.

### 5.8 Look

Toastmasters-like palette (maroon, navy, grey) in the club's own styling; no Toastmasters International logo files are bundled — the admin uploads the club's own artwork. Responsive layout for phones on the public pages; admin works on desktop and tablet.

## 6. Left to the builder

- Exact CSS and print spacing to match Meeting 66 visually.
- Routing style (query string is fine; pretty URLs optional).
- How to test locally (portable PHP + MariaDB in scratchpad is suggested).
- Seed content wording for Home/Contact, marked clearly for the club to edit.

## 7. Calls made by Claude (for the user to check)

- 12-hour AM/PM display; Asia/Colombo timezone.
- Warnings never block publishing, except self-evaluation.
- Phone numbers hidden on public pages unless the officer's `show_phone_public` is on.
- First admin created by a one-time setup page, not stored in SQL.
- No emails in v1.
- Intro allowance of 2:00 per speech by default (matches the analysis).
- Base URL is detected automatically, so the site works in public_html or in a subfolder.
- Members can't edit anything in v1.
