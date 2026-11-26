<?php
$me = require_admin();

if (is_post()) {
    $id = (int)post('id');
    $action = post('action');
    $u = q_one('SELECT id, name, role, status FROM users WHERE id = ?', [$id]);
    if (!$u) {
        flash('error', 'That member no longer exists.');
        redirect('admin_users');
    }
    $adminCount = (int)q_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'approved'");
    $isLastAdmin = $u['role'] === 'admin' && $u['status'] === 'approved' && $adminCount <= 1;
    switch ($action) {
        case 'approve':
            q("UPDATE users SET status = 'approved', decided_at = NOW(), decided_by = ? WHERE id = ?", [$me['id'], $id]);
            flash('success', "{$u['name']} is approved and can now log in.");
            break;
        case 'reject':
            if ($isLastAdmin || $id === (int)$me['id']) {
                flash('error', 'You cannot reject yourself or the last admin.');
                break;
            }
            q("UPDATE users SET status = 'rejected', decided_at = NOW(), decided_by = ? WHERE id = ?", [$me['id'], $id]);
            flash('info', "{$u['name']}'s registration was rejected.");
            break;
        case 'make_admin':
            q("UPDATE users SET role = 'admin' WHERE id = ? AND status = 'approved'", [$id]);
            flash('success', "{$u['name']} is now an admin.");
            break;
        case 'make_member':
            if ($isLastAdmin) {
                flash('error', 'There must be at least one admin. Make someone else an admin first.');
                break;
            }
            q("UPDATE users SET role = 'member' WHERE id = ?", [$id]);
            flash('info', "{$u['name']} is now a regular member.");
            break;
        case 'delete':
            if ($isLastAdmin || $id === (int)$me['id']) {
                flash('error', 'You cannot delete yourself or the last admin.');
                break;
            }
            q('DELETE FROM users WHERE id = ?', [$id]);
            flash('info', "{$u['name']} was deleted. Their past roles stay on old agendas without a name.");
            break;
    }
    redirect('admin_users', ['status' => $_GET['status'] ?? 'all']);
}

$filter = $_GET['status'] ?? 'all';
$where = in_array($filter, ['pending', 'approved', 'rejected'], true) ? 'WHERE status = ?' : '';
$users = q_all("SELECT id, name, email, phone, role, status, created_at FROM users $where ORDER BY FIELD(status,'pending','approved','rejected'), name", $where ? [$filter] : []);
render('admin_users', ['users' => $users, 'filter' => $filter, 'me' => $me], 'Members', 'admin_layout');
