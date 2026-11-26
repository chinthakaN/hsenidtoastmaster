<?php
require_once APP_ROOT . '/app/meeting_repo.php';
require_once APP_ROOT . '/app/docx.php';

$bundle = load_meeting_bundle(get_int('id'));
if (!$bundle || ($bundle['meeting']['status'] !== 'published' && !is_admin())) {
    not_found();
}
$bundle['officers'] = q_all('SELECT title, display_name, phone FROM club_officers WHERE display_name <> \'\' ORDER BY sort_order, id');
$bundle['rules'] = timing_rules();
$bytes = build_docx($bundle);
$name = 'Meeting-' . (int)$bundle['meeting']['number'] . '-agenda.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . strlen($bytes));
header('Cache-Control: private, no-store');
echo $bytes;
