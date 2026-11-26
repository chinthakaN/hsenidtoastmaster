<?php
require_once APP_ROOT . '/app/meeting_repo.php';
$u = require_login();
$uid = (int)$u['id'];
$rows = q_all("
    SELECT m.id, m.number, m.meeting_date, m.start_time, m.theme, m.status, rt.name AS role
      FROM role_assignments ra JOIN meetings m ON m.id = ra.meeting_id JOIN role_types rt ON rt.code = ra.role_code
     WHERE ra.user_id = ? AND m.meeting_date >= CURDATE()
    UNION ALL
    SELECT m.id, m.number, m.meeting_date, m.start_time, m.theme, m.status, 'Speaker'
      FROM speeches s JOIN meetings m ON m.id = s.meeting_id WHERE s.user_id = ? AND m.meeting_date >= CURDATE()
    UNION ALL
    SELECT m.id, m.number, m.meeting_date, m.start_time, m.theme, m.status, 'Speech Evaluator'
      FROM speech_evaluators se JOIN speeches s ON s.id = se.speech_id JOIN meetings m ON m.id = s.meeting_id
     WHERE se.user_id = ? AND m.meeting_date >= CURDATE()
    ORDER BY meeting_date, number", [$uid, $uid, $uid]);
render('my_roles', ['rows' => $rows], 'My roles');
