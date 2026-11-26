<?php
// One-time creation of the first admin. Locked once any approved admin exists.
if (admin_exists()) {
    forbidden('Setup has already been completed. Log in with the admin account.');
}
$errors = [];
$v = ['name' => '', 'email' => ''];
if (is_post()) {
    $v = ['name' => post('name'), 'email' => normalise_email(post('email'))];
    $pw = (string)($_POST['password'] ?? '');
    $errors = registration_errors($v['name'], $v['email'], $pw, (string)($_POST['password_confirm'] ?? ''));
    if (strlen($pw) < 10) {
        $errors[] = 'The admin password must be at least 10 characters.';
    }
    if (!$errors) {
        db()->beginTransaction();
        if ((int)q_val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'approved' FOR UPDATE") > 0) {
            db()->rollBack();
            forbidden('Setup has already been completed.');
        }
        $existing = q_val('SELECT id FROM users WHERE email = ?', [$v['email']]);
        if ($existing) {
            q("UPDATE users SET name = ?, password_hash = ?, role = 'admin', status = 'approved', decided_at = NOW() WHERE id = ?",
                [$v['name'], password_hash($pw, PASSWORD_DEFAULT), $existing]);
        } else {
            q("INSERT INTO users (name, email, password_hash, role, status, decided_at) VALUES (?, ?, ?, 'admin', 'approved', NOW())",
                [$v['name'], $v['email'], password_hash($pw, PASSWORD_DEFAULT)]);
        }
        db()->commit();
        attempt_login($v['email'], $pw);
        flash('success', 'Admin account created. Next, fill in the club details.');
        redirect('admin_club');
    }
}
render('setup', ['errors' => $errors, 'v' => $v], 'First-time setup');
