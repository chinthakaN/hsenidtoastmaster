<?php
// Pure agenda logic: no database, no output. Times are seconds from midnight.

const REQUIRED_ROLES = ['tmod', 'ge', 'timer', 'ah_counter', 'grammarian', 'tt_master', 'saa', 'president'];

/**
 * Compute start times and effective durations.
 * Top-level items run back to back. A parent's duration is the sum of its children.
 * A speech_block needs Σ(max_minutes*60 + intro_sec); override_sec replaces it when set.
 * An item with per_each_sec lasts per_each_sec × per_each_count.
 */
function compute_agenda(int $start_sec, array $items, array $speeches): array
{
    $byParent = [];
    foreach ($items as $it) {
        $byParent[$it['parent_id'] ?? 0][] = $it;
    }
    foreach ($byParent as &$list) {
        usort($list, fn($a, $b) => [$a['sort_order'], $a['id']] <=> [$b['sort_order'], $b['id']]);
    }
    unset($list);
    usort($speeches, fn($a, $b) => [$a['sort_order'], $a['id']] <=> [$b['sort_order'], $b['id']]);

    $build = function (int $parentId, int $t) use (&$build, $byParent, $speeches): array {
        $out = [];
        foreach ($byParent[$parentId] ?? [] as $it) {
            $it['start_sec'] = $t;
            $it['needed_sec'] = null;
            $it['children'] = [];
            $hasChildren = !empty($byParent[$it['id']]);
            if ($hasChildren) {
                [$it['children'], $end] = $build((int)$it['id'], $t);
                $dur = $end - $t;
            } elseif (($it['kind'] ?? 'normal') === 'speech_block') {
                $need = 0;
                $it['speeches'] = [];
                foreach ($speeches as $s) {
                    $s['start_sec'] = $t + $need + (int)($it['intro_sec'] ?? 0); // intro comes before each speech
                    $s['cards'] = speech_cards((int)$s['min_minutes'], (int)$s['max_minutes']);
                    $it['speeches'][] = $s;
                    $need += (int)$s['max_minutes'] * 60 + (int)($it['intro_sec'] ?? 0);
                }
                $it['needed_sec'] = $need;
                $dur = $it['override_sec'] !== null && $it['override_sec'] !== '' ? (int)$it['override_sec'] : $need;
            } elseif (($it['per_each_sec'] ?? null) !== null && $it['per_each_sec'] !== '') {
                $it['needed_sec'] = (int)$it['per_each_sec'] * (int)($it['per_each_count'] ?? 0);
                $dur = $it['override_sec'] !== null && $it['override_sec'] !== '' ? (int)$it['override_sec'] : $it['needed_sec'];
            } else {
                $dur = (int)$it['duration_sec'];
            }
            $it['duration_sec'] = $dur;
            $out[] = $it;
            $t += $dur;
        }
        return [$out, $t];
    };

    [$tree, $end] = $build(0, $start_sec);
    return ['items' => $tree, 'end_sec' => $end];
}

/** 12-hour clock, minutes rounded down: 55800 → "3:30 PM". Wraps past midnight. */
function fmt_time(int $sec): string
{
    $sec = (($sec % 86400) + 86400) % 86400;
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $suffix = $h >= 12 ? 'PM' : 'AM';
    $h12 = $h % 12 === 0 ? 12 : $h % 12;
    return sprintf('%d:%02d %s', $h12, $m, $suffix);
}

/** Duration as mm:ss: 90 → "01:30". */
function fmt_dur(int $sec): string
{
    return sprintf('%02d:%02d', intdiv($sec, 60), $sec % 60);
}

/** "2:30" → 150, "10" → 600 (whole minutes), "" → 0. */
function parse_dur(?string $s): int
{
    $s = trim((string)$s);
    if ($s === '') {
        return 0;
    }
    if (str_contains($s, ':')) {
        [$m, $sec] = array_pad(explode(':', $s, 2), 2, '0');
        return max(0, (int)$m * 60 + (int)$sec);
    }
    return max(0, (int)round((float)$s * 60));
}

/** "HH:MM" (24h, as stored by MySQL TIME) → seconds from midnight. */
function parse_clock(?string $s): int
{
    $p = explode(':', (string)$s);
    return ((int)($p[0] ?? 0)) * 3600 + ((int)($p[1] ?? 0)) * 60;
}

/** Timing cards for a speech: green at min, amber halfway, red at max. */
function speech_cards(int $min, int $max): array
{
    return ['green' => $min * 60, 'amber' => intdiv(($min + $max) * 60, 2), 'red' => $max * 60];
}

/** Flatten a computed tree (depth-first) — used by validation and exports. */
function flatten_items(array $tree, int $depth = 0): array
{
    $out = [];
    foreach ($tree as $it) {
        $it['depth'] = $depth;
        $out[] = $it;
        if (!empty($it['children'])) {
            array_push($out, ...flatten_items($it['children'], $depth + 1));
        }
    }
    return $out;
}

const ROLE_LABELS = [
    'saa' => 'Sergeant at Arms', 'president' => 'President', 'tmod' => 'TMOD', 'ge' => 'General Evaluator',
    'timer' => 'Timer', 'ah_counter' => 'Ah-Counter', 'grammarian' => 'Grammarian', 'rr_master' => 'Round Robin Master',
    'is_host' => 'Interactive Session Host', 'tt_master' => 'Table Topics Master', 'tt_evaluator' => 'Table Topics Evaluator',
    'speaker' => 'Speaker', 'speech_evaluator' => 'Speech Evaluator',
];

const MAX_ROLES_PER_PERSON = 2;

/**
 * Check a computed meeting for the known agenda mistakes.
 * $assignments: [role_code, holder_key, holder_name] (non-speech roles).
 * $speeches: as passed to compute_agenda, each with evaluators [key, name].
 * $meeting: may hold word_of_day/word_meaning/phrase_of_day/phrase_meaning.
 * Returns [level 'warning'|'error', code, message]; only 'error' blocks publishing.
 */
function validate_meeting(array $computed, int $scheduled_end_sec, array $assignments, array $speeches, array $meeting): array
{
    $w = [];
    $add = function (string $level, string $code, string $msg) use (&$w) {
        $w[] = ['level' => $level, 'code' => $code, 'message' => $msg];
    };

    if ($computed['end_sec'] > $scheduled_end_sec) {
        $over = intdiv($computed['end_sec'] - $scheduled_end_sec, 60);
        $add('warning', 'overrun', sprintf('Meeting ends at %s, %d min after the scheduled end of %s.',
            fmt_time($computed['end_sec']), $over, fmt_time($scheduled_end_sec)));
    }

    foreach (flatten_items($computed['items']) as $it) {
        if (trim((string)$it['title']) === '') {
            $add('warning', 'empty_title', 'An agenda item has no title (starts ' . fmt_time($it['start_sec']) . ').');
        }
        if (($it['kind'] ?? '') === 'speech_block' && $it['needed_sec'] > $it['duration_sec']) {
            $add('warning', 'speech_time_short', sprintf('"%s" has %s but the speeches need %s (max times plus introductions).',
                $it['title'], fmt_dur($it['duration_sec']), fmt_dur($it['needed_sec'])));
        }
        if (($it['per_each_sec'] ?? null) !== null && $it['per_each_sec'] !== '' && $it['needed_sec'] !== $it['duration_sec']) {
            $add('warning', 'per_each_mismatch', sprintf('"%s" is set to %s but %d %s × %s = %s.',
                $it['title'], fmt_dur($it['duration_sec']), (int)$it['per_each_count'],
                ROLE_LABELS[$it['per_each_role']] ?? $it['per_each_role'], fmt_dur((int)$it['per_each_sec']), fmt_dur((int)$it['needed_sec'])));
        }
    }

    $present = array_column($assignments, 'role_code');
    $missing = array_diff(REQUIRED_ROLES, $present);
    if ($missing) {
        $add('warning', 'role_missing', 'No one assigned as: ' . implode(', ', array_map(fn($r) => ROLE_LABELS[$r], $missing)) . '.');
    }

    // Count roles per person, speeches and speech evaluations included.
    $count = [];
    $names = [];
    $tally = function (string $key, string $name, string $role) use (&$count, &$names) {
        if ($key === '' || $key === 'g:') {
            return;
        }
        $count[$key][] = $role;
        $names[$key] = $name;
    };
    foreach ($assignments as $a) {
        $tally($a['holder_key'], $a['holder_name'], ROLE_LABELS[$a['role_code']] ?? $a['role_code']);
    }
    foreach ($speeches as $s) {
        $tally($s['speaker_key'], $s['speaker_name'], 'Speaker');
        if (empty($s['evaluators'])) {
            $add('warning', 'no_evaluator', sprintf('%s\'s speech (%s) has no evaluator.', $s['speaker_name'], $s['level_project']));
        }
        foreach ($s['evaluators'] ?? [] as $e) {
            $tally($e['key'], $e['name'], 'Speech Evaluator');
            if ($e['key'] === $s['speaker_key']) {
                $add('error', 'self_evaluation', sprintf('%s is set to evaluate their own speech.', $s['speaker_name']));
            }
        }
    }
    foreach ($count as $key => $roles) {
        if (count($roles) > MAX_ROLES_PER_PERSON) {
            $add('warning', 'role_overload', sprintf('%s holds %d roles: %s.', $names[$key], count($roles), implode(', ', $roles)));
        }
    }

    foreach ([['word_of_day', 'word_meaning', 'Word of the Day'], ['phrase_of_day', 'phrase_meaning', 'Phrase of the Day']] as [$f, $m, $label]) {
        if (trim((string)($meeting[$f] ?? '')) !== '' && trim((string)($meeting[$m] ?? '')) === '') {
            $add('warning', 'incomplete_language', "$label has no meaning.");
        }
    }
    return $w;
}

function has_errors(array $warnings): bool
{
    foreach ($warnings as $w) {
        if ($w['level'] === 'error') {
            return true;
        }
    }
    return false;
}
