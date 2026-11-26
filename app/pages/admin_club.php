<?php
require_admin();

$fields = ['name', 'club_no', 'area', 'district', 'about_text', 'mission', 'meeting_schedule', 'venue_address',
    'attendance_note', 'contact_email', 'website_url', 'instagram_url'];
$errors = [];
if (is_post()) {
    $v = [];
    foreach ($fields as $f) {
        $v[$f] = post($f);
    }
    $v['scheduled_start'] = post('scheduled_start') ?: '15:30';
    $v['scheduled_end'] = post('scheduled_end') ?: '17:00';
    if ($v['name'] === '') {
        $errors[] = 'Club name is required.';
    }
    if ($v['contact_email'] !== '' && !filter_var($v['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Contact email is not valid.';
    }
    foreach (['website_url', 'instagram_url'] as $uf) {
        if ($v[$uf] !== '' && !preg_match('~^https?://~i', $v[$uf])) {
            $errors[] = 'Links must start with http:// or https://.';
        }
    }
    if (parse_clock($v['scheduled_end']) <= parse_clock($v['scheduled_start'])) {
        $errors[] = 'The scheduled end must be after the start.';
    }
    try {
        foreach (['logo_image', 'instagram_qr_image'] as $img) {
            $saved = save_upload($img);
            if ($saved) {
                $v[$img] = $saved;
            }
            if (post("remove_$img") === '1') {
                $v[$img] = null;
            }
        }
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }
    if (!$errors) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($v)));
        $notNull = ['name', 'club_no', 'area', 'district', 'scheduled_start', 'scheduled_end'];
        $vals = [];
        foreach ($v as $k => $x) {
            $vals[] = ($x === '' && !in_array($k, $notNull, true)) ? null : $x;
        }
        q("UPDATE club SET $set WHERE id = 1", $vals);
        flash('success', 'Club settings saved.');
        redirect('admin_club');
    }
}
render('admin_club', ['club' => club(), 'errors' => $errors], 'Club settings', 'admin_layout');
