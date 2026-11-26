<?php
require_admin();
require_once APP_ROOT . '/app/meeting_repo.php';

$club = club();
$errors = [];
$v = [
    'number' => (string)((int)q_val('SELECT COALESCE(MAX(number), 0) FROM meetings') + 1),
    'meeting_date' => date('Y-m-d', strtotime('+7 days')),
    'start_time' => substr((string)($club['scheduled_start'] ?? '15:30'), 0, 5),
    'meeting_type' => 'Regular', 'theme' => '', 'venue' => '', 'online_allowed' => '1',
    'template_id' => (string)(q_val('SELECT MIN(id) FROM agenda_templates') ?? ''),
];
if (is_post()) {
    foreach (array_keys($v) as $k) {
        $v[$k] = post($k);
    }
    if ((int)$v['number'] < 1) {
        $errors[] = 'Enter the meeting number.';
    } elseif (q_val('SELECT id FROM meetings WHERE number = ?', [(int)$v['number']])) {
        $errors[] = "Meeting {$v['number']} already exists.";
    }
    if (!DateTime::createFromFormat('Y-m-d', $v['meeting_date'])) {
        $errors[] = 'Enter a valid date.';
    }
    if (!preg_match('/^\d{1,2}:\d{2}$/', $v['start_time'])) {
        $errors[] = 'Enter a valid start time.';
    }
    if (!$errors) {
        $id = create_meeting_from_template((int)$v['template_id'], $v);
        flash('success', "Meeting {$v['number']} created. Next, assign the roles.");
        redirect('admin_meeting_edit', ['id' => $id, 'tab' => 'roles']);
    }
}
$meetings = q_all('SELECT * FROM meetings ORDER BY meeting_date DESC, number DESC');
$templates = q_all('SELECT id, name FROM agenda_templates ORDER BY name');
render('admin_meetings', compact('meetings', 'templates', 'errors', 'v'), 'Meetings', 'admin_layout');
