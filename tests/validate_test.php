<?php
require_once __DIR__ . '/../app/agenda.php';

function asg(string $role, string $key, string $name = ''): array
{
    return ['role_code' => $role, 'holder_key' => $key, 'holder_name' => $name ?: $key];
}

function full_roles(): array
{
    $a = [];
    foreach (REQUIRED_ROLES as $n => $r) {
        $a[] = asg($r, "u:r$n");
    }
    return $a;
}

function codes(array $w): array
{
    $c = array_map(fn($x) => $x['code'], $w);
    sort($c);
    return $c;
}

const END_5PM = 17 * 3600;

t('test_overrun_and_speech_short', function () {
    $sp = [];
    foreach ([[4, 6], [5, 7], [5, 7], [5, 7]] as $n => [$min, $max]) {
        $sp[] = speech($n + 1, $min, $max, "u:s$n", [['key' => "u:e$n", 'name' => 'E']]);
    }
    $r = compute_agenda(15 * 3600 + 1800, meeting66_items(), $sp);
    $w = validate_meeting($r, END_5PM, full_roles(), $r['items'][5]['speeches'], []);
    eq(codes($w), ['overrun', 'speech_time_short']);
    ok(str_contains($w[0]['message'] . $w[1]['message'], '5:29 PM'), 'overrun message names end time');
});

t('test_no_evaluator', function () {
    $sp = [speech(1, 5, 7, 'u:1', [['key' => 'u:2', 'name' => 'B']]), speech(3, 5, 7, 'u:3', [])];
    $r = compute_agenda(0, [], $sp);
    $w = validate_meeting($r, 86399, full_roles(), $sp, []);
    eq(codes($w), ['no_evaluator']);
    eq($w[0]['level'], 'warning');
});

t('test_per_each_mismatch', function () {
    $items = [item(1, 'TT evaluators', 0, ['per_each_sec' => 120, 'per_each_role' => 'tt_evaluator', 'per_each_count' => 1, 'override_sec' => 480])];
    $r = compute_agenda(0, $items, []);
    eq(codes(validate_meeting($r, 86399, full_roles(), [], [])), ['per_each_mismatch']);
});

t('test_role_missing', function () {
    $roles = array_values(array_filter(full_roles(), fn($a) => $a['role_code'] !== 'tmod'));
    $w = validate_meeting(compute_agenda(0, [], []), 86399, $roles, [], []);
    eq(codes($w), ['role_missing']);
    ok(str_contains($w[0]['message'], 'TMOD'));
});

t('test_role_overload', function () {
    $adisha = 'u:adisha';
    $sp = [
        speech(1, 5, 7, $adisha, [['key' => 'u:x', 'name' => 'X']]),
        speech(2, 5, 7, 'u:y', [['key' => $adisha, 'name' => 'Adisha']]),
        speech(3, 5, 7, 'u:z', [['key' => $adisha, 'name' => 'Adisha']]),
    ];
    $roles = array_merge(full_roles(), [asg('tt_evaluator', $adisha, 'Adisha')]);
    $w = validate_meeting(compute_agenda(0, [], $sp), 86399, $roles, $sp, []);
    eq(codes($w), ['role_overload']);
    ok(str_contains($w[0]['message'], 'Adisha') && str_contains($w[0]['message'], '4'));
});

t('test_guest_overlap', function () {
    $roles = full_roles();
    $roles[4] = asg('grammarian', 'g:ann', 'Ann');
    $roles[2] = asg('timer', 'g:ann', 'Ann');
    $sp = [speech(1, 5, 7, 'g:ann', [['key' => 'u:q', 'name' => 'Q']])];
    eq(codes(validate_meeting(compute_agenda(0, [], $sp), 86399, $roles, $sp, [])), ['role_overload']);
});

t('test_self_evaluation_is_error', function () {
    $sp = [speech(1, 5, 7, 'u:1', [['key' => 'u:1', 'name' => 'Self']])];
    $w = validate_meeting(compute_agenda(0, [], $sp), 86399, full_roles(), $sp, []);
    eq(codes($w), ['self_evaluation']);
    eq($w[0]['level'], 'error');
    ok(has_errors($w));
});

t('test_incomplete_language', function () {
    $w = validate_meeting(compute_agenda(0, [], []), 86399, full_roles(), [], ['word_of_day' => 'Poise', 'word_meaning' => '']);
    eq(codes($w), ['incomplete_language']);
});

t('test_empty_title', function () {
    $w = validate_meeting(compute_agenda(0, [item(1, '  ', 60)], []), 86399, full_roles(), [], []);
    eq(codes($w), ['empty_title']);
});

t('test_clean_meeting', function () {
    $sp = [speech(1, 5, 7, 'u:1', [['key' => 'u:2', 'name' => 'B']])];
    $w = validate_meeting(compute_agenda(0, [item(1, 'Prepared', 0, ['kind' => 'speech_block', 'intro_sec' => 120])], $sp), 86399, full_roles(), $sp,
        ['word_of_day' => 'Poise', 'word_meaning' => 'Graceful composure']);
    eq($w, []);
    ok(!has_errors($w));
});
