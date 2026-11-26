<?php
require_once __DIR__ . '/../app/agenda.php';

function item(int $id, string $title, int $sec, array $extra = []): array
{
    return array_merge([
        'id' => $id, 'parent_id' => null, 'title' => $title, 'duration_sec' => $sec,
        'kind' => 'normal', 'intro_sec' => 0, 'override_sec' => null, 'role_code' => null,
        'per_each_sec' => null, 'per_each_role' => null, 'per_each_count' => 0, 'sort_order' => $id,
    ], $extra);
}

function speech(int $id, int $min, int $max, string $key = 'u:1', array $evals = []): array
{
    return ['id' => $id, 'speaker_key' => $key, 'speaker_name' => "S$id", 'pathway' => 'P', 'level_project' => 'L1 P1',
        'title' => '', 'min_minutes' => $min, 'max_minutes' => $max, 'sort_order' => $id, 'evaluators' => $evals];
}

function meeting66_items(): array
{
    return [
        item(1, 'Greetings & Fellowship', 600),
        item(2, 'Start of the Meeting', 0),
        item(21, 'SAA', 300, ['parent_id' => 2]),
        item(22, 'President', 120, ['parent_id' => 2]),
        item(23, 'Introduction of TMOD', 180, ['parent_id' => 2]),
        item(3, 'Introduction to Role Players', 300),
        item(4, 'Introduction of RR Master by TMOD', 60),
        item(5, 'Round Robin', 600),
        item(6, 'Prepared Speech Session', 0, ['kind' => 'speech_block', 'intro_sec' => 120, 'override_sec' => 1440]),
        item(7, 'Interactive Session', 600),
        item(8, 'TMOD introduces Table Topics Master', 60),
        item(9, 'TT Master introduces role & evaluators', 60),
        item(10, 'Table Topics Session', 600),
        item(11, 'TMOD invites the General Evaluator', 30),
        item(12, 'Evaluation Session', 1920),
        item(13, 'GE returns control to TMOD', 60),
        item(14, 'TMOD hands over to President', 120),
        item(15, "President's closing remarks", 120),
        item(16, 'Adjournment', 0),
    ];
}

function meeting66_speeches(): array
{
    return [speech(1, 4, 6), speech(2, 5, 7), speech(3, 5, 7), speech(4, 5, 7)];
}

t('test_meeting66_times', function () {
    $r = compute_agenda(15 * 3600 + 1800, meeting66_items(), meeting66_speeches());
    $starts = array_map(fn($i) => fmt_time($i['start_sec']), $r['items']);
    eq($starts, ['3:30 PM', '3:40 PM', '3:50 PM', '3:55 PM', '3:56 PM', '4:06 PM', '4:30 PM', '4:40 PM', '4:41 PM',
        '4:42 PM', '4:52 PM', '4:52 PM', '5:24 PM', '5:25 PM', '5:27 PM', '5:29 PM']);
    eq($r['end_sec'], 15 * 3600 + 1800 + 7170);
    eq(fmt_time($r['end_sec']), '5:29 PM');
    eq($r['items'][1]['duration_sec'], 600, 'parent = sum of children');
    eq(array_map(fn($c) => fmt_time($c['start_sec']), $r['items'][1]['children']), ['3:40 PM', '3:45 PM', '3:47 PM']);
    eq($r['items'][5]['needed_sec'], 2100);
    eq($r['items'][5]['duration_sec'], 1440, 'override wins');
});

t('test_parent_sums_children', function () {
    $items = [item(1, 'Evaluation Session', 1920)];
    foreach ([1, 1, 8, 8, 1, 1, 4, 5] as $n => $m) {
        $items[] = item(100 + $n, "sub$n", $m * 60, ['parent_id' => 1]);
    }
    $r = compute_agenda(0, $items, []);
    eq($r['items'][0]['duration_sec'], 29 * 60);
    eq(fmt_dur($r['items'][0]['duration_sec']), '29:00');
});

t('test_speech_block_need', function () {
    $items = [item(1, 'Prepared', 0, ['kind' => 'speech_block', 'intro_sec' => 120])];
    $sp = [speech(1, 4, 6), speech(2, 5, 7), speech(3, 5, 7), speech(4, 5, 7)];
    $r = compute_agenda(0, $items, $sp);
    eq($r['items'][0]['needed_sec'], 2100);
    eq($r['items'][0]['duration_sec'], 2100);
    eq(count($r['items'][0]['speeches']), 4);
    eq(array_column($r['items'][0]['speeches'], 'start_sec'), [120, 600, 1140, 1680], 'each speech starts after its intro');
});

t('test_empty_speech_block', function () {
    $r = compute_agenda(0, [item(1, 'Prepared', 0, ['kind' => 'speech_block', 'intro_sec' => 120])], []);
    eq($r['items'][0]['duration_sec'], 0);
    eq($r['end_sec'], 0);
    $r2 = compute_agenda(0, [], []);
    eq($r2['items'], []);
});

t('test_per_each', function () {
    $r = compute_agenda(0, [item(1, 'TT evaluators', 0, ['per_each_sec' => 120, 'per_each_role' => 'tt_evaluator', 'per_each_count' => 1])], []);
    eq($r['items'][0]['duration_sec'], 120);
});

t('test_cards', function () {
    eq(speech_cards(4, 6), ['green' => 240, 'amber' => 300, 'red' => 360]);
    eq(speech_cards(5, 7), ['green' => 300, 'amber' => 360, 'red' => 420]);
});

t('test_fmt_time_wraps', function () {
    eq(fmt_time(86400 + 60), '12:01 AM');
    eq(fmt_time(15 * 3600 + 1800), '3:30 PM');
    eq(fmt_time(12 * 3600), '12:00 PM');
    eq(fmt_dur(90), '01:30');
    eq(fmt_dur(0), '00:00');
    eq(parse_dur('2:30'), 150);
    eq(parse_dur('10'), 600);
    eq(parse_dur(''), 0);
});
