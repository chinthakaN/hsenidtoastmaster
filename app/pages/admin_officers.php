<?php
require_admin();

if (is_post()) {
    $rows = post_arr('o');
    db()->beginTransaction();
    $keep = [];
    foreach ($rows as $key => $r) {
        $title = trim((string)($r['title'] ?? ''));
        if ($title === '') {
            continue;
        }
        $userId = (int)($r['user_id'] ?? 0) ?: null;
        $name = trim((string)($r['display_name'] ?? ''));
        if ($userId && $name === '') {
            $name = (string)q_val('SELECT name FROM users WHERE id = ?', [$userId]);
        }
        $vals = [$title, $userId, $name, trim((string)($r['phone'] ?? '')) ?: null, !empty($r['show_phone_public']) ? 1 : 0, (int)($r['sort_order'] ?? 0)];
        if (ctype_digit((string)$key)) {
            q('UPDATE club_officers SET title = ?, user_id = ?, display_name = ?, phone = ?, show_phone_public = ?, sort_order = ? WHERE id = ?', [...$vals, (int)$key]);
            $keep[] = (int)$key;
        } else {
            q('INSERT INTO club_officers (title, user_id, display_name, phone, show_phone_public, sort_order) VALUES (?, ?, ?, ?, ?, ?)', $vals);
            $keep[] = (int)db()->lastInsertId();
        }
    }
    if ($keep) {
        $in = implode(',', array_fill(0, count($keep), '?'));
        q("DELETE FROM club_officers WHERE id NOT IN ($in)", $keep);
    } else {
        q('DELETE FROM club_officers');
    }
    db()->commit();
    flash('success', 'Officers saved.');
    redirect('admin_officers');
}

$officers = q_all('SELECT * FROM club_officers ORDER BY sort_order, id');
$members = q_all("SELECT id, name FROM users WHERE status = 'approved' ORDER BY name");
render('admin_officers', compact('officers', 'members'), 'Officers', 'admin_layout');
