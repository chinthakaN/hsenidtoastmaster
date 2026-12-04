<?php
// Home page slides: input rules, "is it showing today", status.

const SLIDE_MAX_BYTES = 5 * 1024 * 1024;
const SLIDE_IMAGE_TYPES = ['png', 'jpg', 'webp'];

function is_ymd(string $d): bool
{
    $dt = DateTime::createFromFormat('!Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

/** Validates slide text, button and dates; returns user-facing messages. */
function slide_errors(array $in): array
{
    $v = fn(string $k) => trim((string)($in[$k] ?? ''));
    $err = [];
    foreach (['heading', 'body', 'button_label', 'button_url'] as $k) {
        if (!mb_check_encoding($v($k), 'UTF-8')) {
            return ['The text contains characters that could not be read. Please retype it.'];
        }
    }
    if (mb_strlen($v('heading')) > 120) {
        $err[] = 'The heading can be at most 120 characters.';
    }
    if (mb_strlen($v('body')) > 300) {
        $err[] = 'The text can be at most 300 characters.';
    }
    if (mb_strlen($v('button_label')) > 40) {
        $err[] = 'The button label can be at most 40 characters.';
    }
    if (($v('button_label') === '') !== ($v('button_url') === '')) {
        $err[] = 'Give the button both a label and a link, or neither.';
    }
    if ($v('button_url') !== '' && !is_http_url($v('button_url'))) {
        $err[] = 'Links must start with http:// or https://.';
    }
    if (mb_strlen($v('button_url')) > 255) {
        $err[] = 'The button link can be at most 255 characters.';
    }
    $from = $v('show_from');
    $until = $v('show_until');
    if (($from !== '' && !is_ymd($from)) || ($until !== '' && !is_ymd($until))) {
        $err[] = 'Enter dates as YYYY-MM-DD.';
    } elseif ($from !== '' && $until !== '' && $until < $from) {
        $err[] = 'The end date must be on or after the start date.';
    }
    return $err;
}

/** One of: showing, scheduled, expired, hidden. Dates are inclusive. */
function slide_status(array $s, string $today): string
{
    if (!(int)$s['is_active']) {
        return 'hidden';
    }
    if (!empty($s['show_from']) && $today < $s['show_from']) {
        return 'scheduled';
    }
    if (!empty($s['show_until']) && $today > $s['show_until']) {
        return 'expired';
    }
    return 'showing';
}

function slide_is_showing(array $s, string $today): bool
{
    return slide_status($s, $today) === 'showing';
}

/** Slides for the home page today, in display order. */
function showing_slides(): array
{
    $today = date('Y-m-d');
    try {
        $all = q_all('SELECT * FROM home_slides WHERE is_active = 1 ORDER BY sort_order, id');
    } catch (PDOException $e) {
        // Table not created yet (migration not imported): fall back to the plain banner.
        error_log('[toastmasters] home_slides unavailable: ' . $e->getMessage());
        return [];
    }
    return array_values(array_filter($all, fn($s) => slide_is_showing($s, $today)));
}

/** Image URL for a slide: built-in slides carry 'src', uploaded ones an 'image' file name. */
function slide_src(array $s): string
{
    return !empty($s['src']) ? (string)$s['src'] : upload_url($s['image'] ?? null);
}

/**
 * Built-in slides shown when no admin slide is showing (original artwork in assets/img/slides).
 * The first has no heading, so it shows the club name, description and the usual buttons.
 */
function default_slides(array $club): array
{
    $schedule = trim((string)($club['meeting_schedule'] ?? ''));
    $blank = ['image' => null, 'heading' => '', 'body' => '', 'button_label' => '', 'button_url' => ''];
    return [
        ['src' => asset('assets/img/slides/default-1.svg')] + $blank,
        ['src' => asset('assets/img/slides/default-2.svg'),
            'heading' => 'Find your voice',
            'body' => 'Every meeting is a safe stage to practise speaking, get friendly feedback and grow as a leader.',
            'button_label' => 'See our meetings', 'button_url' => url('meetings')] + $blank,
        ['src' => asset('assets/img/slides/default-3.svg'),
            'heading' => 'Guests are always welcome',
            'body' => 'Come and watch a meeting — no need to speak unless you want to.' . ($schedule !== '' ? " Meeting times: $schedule." : ''),
            'button_label' => 'Get in touch', 'button_url' => url('contact')] + $blank,
    ];
}
