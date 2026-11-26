<?php
require_admin();
require_once APP_ROOT . '/app/meeting_repo.php';

$pending = q_all("SELECT id, name, email, created_at FROM users WHERE status = 'pending' ORDER BY created_at");
$next = q_one('SELECT * FROM meetings WHERE meeting_date >= CURDATE() ORDER BY meeting_date, number LIMIT 1');
$warnings = $next ? load_meeting_bundle((int)$next['id'])['warnings'] : [];
$stats = [
    'members' => (int)q_val("SELECT COUNT(*) FROM users WHERE status = 'approved'"),
    'meetings' => (int)q_val('SELECT COUNT(*) FROM meetings'),
];
render('admin_dashboard', compact('pending', 'next', 'warnings', 'stats'), 'Admin', 'admin_layout');
