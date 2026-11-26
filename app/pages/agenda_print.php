<?php
require_once APP_ROOT . '/app/meeting_repo.php';

$bundle = load_meeting_bundle(get_int('id'));
if (!$bundle || ($bundle['meeting']['status'] !== 'published' && !is_admin())) {
    not_found();
}
$bundle['officers'] = q_all('SELECT title, display_name, phone FROM club_officers WHERE display_name <> \'\' ORDER BY sort_order, id');
$bundle['rules'] = timing_rules();
render('agenda_print', $bundle, 'Meeting ' . $bundle['meeting']['number'] . ' agenda', 'print_layout');
