<?php
// Loading and saving meetings, items, roles and speeches.

const ITEM_COLS = ['parent_id', 'title', 'duration_sec', 'kind', 'intro_sec', 'override_sec', 'role_code', 'per_each_sec', 'per_each_role', 'card_segment', 'sort_order'];
const SPEECH_ROLES = ['speaker', 'speech_evaluator']; // come from the speeches table, not role_assignments

function role_types(): array
{
    static $r = null;
    return $r ??= q_all('SELECT code, name, allows_multiple FROM role_types ORDER BY sort_order');
}

function timing_rules(): array
{
    static $r = null;
    if ($r === null) {
        $r = [];
        foreach (q_all('SELECT * FROM timing_rules') as $row) {
            $r[$row['segment']] = $row;
        }
    }
    return $r;
}

function holder_name(?string $memberName, ?string $guest): string
{
    return $memberName !== null && $memberName !== '' ? $memberName : trim((string)$guest);
}

/** Everything needed to show, check or export one meeting. Null when not found. */
function load_meeting_bundle(int $id): ?array
{
    $meeting = q_one('SELECT * FROM meetings WHERE id = ?', [$id]);
    if (!$meeting) {
        return null;
    }
    $club = club();

    $assignments = [];
    foreach (q_all('SELECT ra.*, u.name AS member_name FROM role_assignments ra LEFT JOIN users u ON u.id = ra.user_id
                    WHERE ra.meeting_id = ? ORDER BY ra.sort_order, ra.id', [$id]) as $a) {
        $name = holder_name($a['member_name'], $a['guest_name']);
        if ($name === '') {
            continue;
        }
        $assignments[] = ['id' => (int)$a['id'], 'role_code' => $a['role_code'], 'user_id' => $a['user_id'] ? (int)$a['user_id'] : null,
            'guest_name' => $a['guest_name'], 'holder_key' => holder_key($a['user_id'] ? (int)$a['user_id'] : null, $a['guest_name']), 'holder_name' => $name];
    }

    $evals = [];
    foreach (q_all('SELECT se.*, u.name AS member_name FROM speech_evaluators se JOIN speeches s ON s.id = se.speech_id
                    LEFT JOIN users u ON u.id = se.user_id WHERE s.meeting_id = ? ORDER BY se.id', [$id]) as $ev) {
        $name = holder_name($ev['member_name'], $ev['guest_name']);
        if ($name === '') {
            continue;
        }
        $evals[(int)$ev['speech_id']][] = ['id' => (int)$ev['id'], 'user_id' => $ev['user_id'] ? (int)$ev['user_id'] : null, 'guest_name' => $ev['guest_name'],
            'key' => holder_key($ev['user_id'] ? (int)$ev['user_id'] : null, $ev['guest_name']), 'name' => $name];
    }

    $speeches = [];
    $evalCount = 0;
    foreach (q_all('SELECT s.*, u.name AS member_name FROM speeches s LEFT JOIN users u ON u.id = s.user_id
                    WHERE s.meeting_id = ? ORDER BY s.sort_order, s.id', [$id]) as $s) {
        $e = $evals[(int)$s['id']] ?? [];
        $evalCount += count($e);
        $speeches[] = ['id' => (int)$s['id'], 'user_id' => $s['user_id'] ? (int)$s['user_id'] : null, 'guest_name' => $s['guest_name'],
            'speaker_key' => holder_key($s['user_id'] ? (int)$s['user_id'] : null, $s['guest_name']),
            'speaker_name' => holder_name($s['member_name'], $s['guest_name']) ?: '(speaker to be confirmed)',
            'pathway' => (string)$s['pathway'], 'level_project' => (string)$s['level_project'], 'title' => (string)$s['title'],
            'min_minutes' => (int)$s['min_minutes'], 'max_minutes' => (int)$s['max_minutes'], 'sort_order' => (int)$s['sort_order'], 'evaluators' => $e];
    }

    $roleCounts = array_count_values(array_column($assignments, 'role_code'));
    $roleCounts['speech_evaluator'] = $evalCount;
    $roleCounts['speaker'] = count($speeches);

    $items = array_map(fn($r) => item_row_for_compute($r, $roleCounts), q_all('SELECT * FROM meeting_items WHERE meeting_id = ? ORDER BY sort_order, id', [$id]));

    $computed = compute_agenda(parse_clock($meeting['start_time']), $items, $speeches);
    $warnings = validate_meeting($computed, parse_clock($club['scheduled_end'] ?? '17:00'), $assignments, $speeches, $meeting);

    $holders = [];
    foreach ($assignments as $a) {
        $holders[$a['role_code']][] = $a['holder_name'];
    }
    foreach ($speeches as $s) {
        $holders['speaker'][] = $s['speaker_name'];
        foreach ($s['evaluators'] as $e) {
            $holders['speech_evaluator'][] = $e['name'];
        }
    }
    foreach ($holders as $k => $list) {
        $holders[$k] = array_values(array_unique($list));
    }

    return compact('meeting', 'club', 'items', 'speeches', 'assignments', 'computed', 'warnings', 'holders');
}

function item_row_for_compute(array $r, array $roleCounts = []): array
{
    return [
        'id' => (int)$r['id'], 'parent_id' => $r['parent_id'] !== null ? (int)$r['parent_id'] : null, 'title' => (string)$r['title'],
        'duration_sec' => (int)$r['duration_sec'], 'kind' => $r['kind'], 'intro_sec' => (int)$r['intro_sec'],
        'override_sec' => $r['override_sec'] !== null ? (int)$r['override_sec'] : null, 'role_code' => $r['role_code'],
        'per_each_sec' => $r['per_each_sec'] !== null ? (int)$r['per_each_sec'] : null, 'per_each_role' => $r['per_each_role'],
        'per_each_count' => $r['per_each_role'] ? (int)($roleCounts[$r['per_each_role']] ?? 0) : 0,
        'card_segment' => $r['card_segment'] ?? null, 'sort_order' => (int)$r['sort_order'],
    ];
}

/** Copy rows from one item table into another, keeping the parent links. */
function copy_items(array $rows, string $table, string $fkCol, int $fkId): void
{
    usort($rows, fn($a, $b) => ($a['parent_id'] === null ? 0 : 1) <=> ($b['parent_id'] === null ? 0 : 1));
    $map = [];
    $cols = implode(', ', ITEM_COLS);
    $ph = implode(', ', array_fill(0, count(ITEM_COLS) + 1, '?'));
    foreach ($rows as $r) {
        $vals = [];
        foreach (ITEM_COLS as $c) {
            $vals[] = $c === 'parent_id' ? ($r['parent_id'] !== null ? ($map[(int)$r['parent_id']] ?? null) : null) : $r[$c];
        }
        q("INSERT INTO $table ($fkCol, $cols) VALUES ($ph)", [$fkId, ...$vals]);
        $map[(int)$r['id']] = (int)db()->lastInsertId();
    }
}

function create_meeting_from_template(int $templateId, array $fields): int
{
    db()->beginTransaction();
    q('INSERT INTO meetings (number, meeting_date, start_time, meeting_type, theme, venue, online_allowed) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        (int)$fields['number'], $fields['meeting_date'], $fields['start_time'], $fields['meeting_type'] ?: 'Regular',
        $fields['theme'] ?: null, $fields['venue'] ?: null, !empty($fields['online_allowed']) ? 1 : 0,
    ]);
    $id = (int)db()->lastInsertId();
    if ($templateId) {
        copy_items(q_all('SELECT * FROM template_items WHERE template_id = ?', [$templateId]), 'meeting_items', 'meeting_id', $id);
    }
    db()->commit();
    return $id;
}

/** Save the template as it is now, from a meeting. */
function save_meeting_as_template(int $meetingId, string $name): int
{
    db()->beginTransaction();
    q('INSERT INTO agenda_templates (name) VALUES (?)', [$name]);
    $tid = (int)db()->lastInsertId();
    copy_items(q_all('SELECT * FROM meeting_items WHERE meeting_id = ?', [$meetingId]), 'template_items', 'template_id', $tid);
    db()->commit();
    return $tid;
}

/**
 * Save the item editor form. $rows keyed by existing id or a new key ("n…").
 * Each row: title, dur (mm:ss), kind, intro (mm:ss), override (mm:ss or ''), role_code, per_each (mm:ss or ''),
 * per_each_role, card_segment, sort_order, parent_id (existing top-level id or '').
 * Rows with an empty title and no existing id are ignored; existing rows missing from $rows are deleted.
 */
function save_item_rows(string $table, string $fkCol, int $fkId, array $rows): void
{
    $validRoles = array_column(role_types(), 'code');
    $validSegments = array_keys(timing_rules());
    $existing = array_map('intval', array_column(q_all("SELECT id FROM $table WHERE $fkCol = ?", [$fkId]), 'id'));
    db()->beginTransaction();
    $kept = [];
    $pending = [];
    foreach ($rows as $key => $r) {
        if (!is_array($r)) {
            continue;
        }
        $title = trim((string)($r['title'] ?? ''));
        $isExisting = ctype_digit((string)$key) && in_array((int)$key, $existing, true);
        if ($title === '' && !$isExisting) {
            continue;
        }
        $role = in_array($r['role_code'] ?? '', $validRoles, true) ? $r['role_code'] : null;
        $perRole = in_array($r['per_each_role'] ?? '', $validRoles, true) ? $r['per_each_role'] : null;
        $perEach = trim((string)($r['per_each'] ?? '')) !== '' ? parse_dur($r['per_each']) : null;
        $override = trim((string)($r['override'] ?? '')) !== '' ? parse_dur($r['override']) : null;
        $kind = ($r['kind'] ?? '') === 'speech_block' ? 'speech_block' : 'normal';
        $vals = [
            'parent_id' => ctype_digit((string)($r['parent_id'] ?? '')) ? (int)$r['parent_id'] : null,
            'title' => mb_substr($title, 0, 200),
            'duration_sec' => parse_dur($r['dur'] ?? ''),
            'kind' => $kind,
            'intro_sec' => $kind === 'speech_block' ? parse_dur($r['intro'] ?? '') : 0,
            'override_sec' => ($kind === 'speech_block' || $perEach !== null) ? $override : null,
            'role_code' => $role,
            'per_each_sec' => $perRole ? $perEach : null,
            'per_each_role' => $perEach !== null ? $perRole : null,
            'card_segment' => in_array($r['card_segment'] ?? '', $validSegments, true) ? $r['card_segment'] : null,
            'sort_order' => (int)($r['sort_order'] ?? 0),
        ];
        $pending[] = [$isExisting ? (int)$key : null, $vals];
    }
    // Insert/update top-level rows first so parents exist; children only point at existing top-level ids.
    $topLevel = [];
    foreach ($pending as [$id, $vals]) {
        if ($vals['parent_id'] === null) {
            $topLevel[] = $id;
        }
    }
    foreach ($pending as [$id, $vals]) {
        if ($vals['parent_id'] !== null && (!in_array($vals['parent_id'], $topLevel, true) || $vals['parent_id'] === $id)) {
            $vals['parent_id'] = null; // parent removed, is itself a child, or self-reference → make top-level
        }
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", ITEM_COLS));
            q("UPDATE $table SET $set WHERE id = ? AND $fkCol = ?", [...array_values($vals), $id, $fkId]);
            $kept[] = $id;
        } else {
            $cols = implode(', ', ITEM_COLS);
            $ph = implode(', ', array_fill(0, count(ITEM_COLS) + 1, '?'));
            q("INSERT INTO $table ($fkCol, $cols) VALUES ($ph)", [$fkId, ...array_values($vals)]);
            $kept[] = (int)db()->lastInsertId();
        }
    }
    $gone = array_diff($existing, $kept);
    if ($gone) {
        $in = implode(',', array_fill(0, count($gone), '?'));
        q("UPDATE $table SET parent_id = NULL WHERE parent_id IN ($in) AND $fkCol = ?", [...array_values($gone), $fkId]);
        q("DELETE FROM $table WHERE id IN ($in) AND $fkCol = ?", [...array_values($gone), $fkId]);
    }
    db()->commit();
}

/** Parse a member/guest picker value: "123" → [123, null], "guest" + name → [null, name], "" → [null, null]. */
function parse_holder(string $pick, string $guest): array
{
    if (ctype_digit($pick) && (int)$pick > 0) {
        return [(int)$pick, null];
    }
    $guest = trim($guest);
    return $pick === 'guest' && $guest !== '' ? [null, mb_substr($guest, 0, 120)] : [null, null];
}

/** Replace all non-speech role assignments. $rows: [role_code, pick, guest]. */
function save_assignments(int $meetingId, array $rows): void
{
    $valid = array_diff(array_column(role_types(), 'code'), SPEECH_ROLES);
    db()->beginTransaction();
    q('DELETE FROM role_assignments WHERE meeting_id = ?', [$meetingId]);
    $n = 0;
    foreach ($rows as $r) {
        $code = (string)($r['role_code'] ?? '');
        if (!in_array($code, $valid, true)) {
            continue;
        }
        [$uid, $guest] = parse_holder((string)($r['pick'] ?? ''), (string)($r['guest'] ?? ''));
        if ($uid === null && $guest === null) {
            continue;
        }
        q('INSERT INTO role_assignments (meeting_id, role_code, user_id, guest_name, sort_order) VALUES (?, ?, ?, ?, ?)', [$meetingId, $code, $uid, $guest, $n++]);
    }
    db()->commit();
}

/** Replace all speeches with their evaluators (0–2 each). */
function save_speeches(int $meetingId, array $rows): void
{
    db()->beginTransaction();
    q('DELETE FROM speeches WHERE meeting_id = ?', [$meetingId]);
    $n = 0;
    foreach ($rows as $r) {
        [$uid, $guest] = parse_holder((string)($r['pick'] ?? ''), (string)($r['guest'] ?? ''));
        $pathway = trim((string)($r['pathway'] ?? ''));
        if ($uid === null && $guest === null && $pathway === '' && trim((string)($r['level_project'] ?? '')) === '') {
            continue;
        }
        $min = max(1, min(60, (int)($r['min_minutes'] ?? 5)));
        $max = max($min, min(60, (int)($r['max_minutes'] ?? 7)));
        q('INSERT INTO speeches (meeting_id, user_id, guest_name, pathway, level_project, title, min_minutes, max_minutes, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $meetingId, $uid, $guest, mb_substr($pathway, 0, 80) ?: null, mb_substr(trim((string)($r['level_project'] ?? '')), 0, 40) ?: null,
            mb_substr(trim((string)($r['title'] ?? '')), 0, 200) ?: null, $min, $max, $n++,
        ]);
        $sid = (int)db()->lastInsertId();
        foreach ([1, 2] as $k) {
            [$eu, $eg] = parse_holder((string)($r["eval{$k}_pick"] ?? ''), (string)($r["eval{$k}_guest"] ?? ''));
            if ($eu !== null || $eg !== null) {
                q('INSERT INTO speech_evaluators (speech_id, user_id, guest_name) VALUES (?, ?, ?)', [$sid, $eu, $eg]);
            }
        }
    }
    db()->commit();
}

function approved_members(): array
{
    static $m = null;
    return $m ??= q_all("SELECT id, name FROM users WHERE status = 'approved' ORDER BY name");
}

/** Name of any user (approved or not), for keeping existing picks visible. */
function member_name(int $id): ?string
{
    static $cache = [];
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = q_val('SELECT name FROM users WHERE id = ?', [$id]);
    }
    return $cache[$id];
}

/** Officers for printed agendas. Phone numbers only where the officer agreed, unless an admin is printing. */
function officers_for_agenda(): array
{
    $phone = is_admin() ? 'phone' : 'IF(show_phone_public = 1, phone, NULL) AS phone';
    return q_all("SELECT title, display_name, $phone FROM club_officers WHERE display_name <> '' ORDER BY sort_order, id");
}

/** Names of who holds a role, joined for printing. */
function holders_text(array $holders, ?string $role): string
{
    return $role ? implode(', ', $holders[$role] ?? []) : '';
}
