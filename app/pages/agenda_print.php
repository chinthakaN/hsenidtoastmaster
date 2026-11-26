<?php
require_once APP_ROOT . '/app/meeting_repo.php';

$bundle = load_meeting_bundle(get_int('id'));
if (!$bundle || ($bundle['meeting']['status'] !== 'published' && !is_admin())) {
    not_found();
}
$bundle['officers'] = officers_for_agenda();
$bundle['rules'] = timing_rules();
render('agenda_print', $bundle, 'Meeting ' . $bundle['meeting']['number'] . ' agenda', 'print_layout');
