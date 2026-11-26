<?php
require_once APP_ROOT . '/app/meeting_repo.php';

$id = get_int('id');
if (!$id) {
    $id = (int)q_val("SELECT id FROM meetings WHERE status = 'published' AND meeting_date >= CURDATE() ORDER BY meeting_date, number LIMIT 1");
}
$bundle = $id ? load_meeting_bundle($id) : null;
if (!$bundle || ($bundle['meeting']['status'] !== 'published' && !is_admin())) {
    not_found();
}
render('meeting', $bundle, 'Meeting ' . $bundle['meeting']['number']);
