<?php
if (current_user()) {
    redirect('home');
}
$errors = [];
$v = ['name' => '', 'email' => '', 'phone' => ''];
$done = false;
if (is_post()) {
    $v = ['name' => post('name'), 'email' => normalise_email(post('email')), 'phone' => post('phone')];
    $pw = (string)($_POST['password'] ?? '');
    $errors = registration_errors($v['name'], $v['email'], $pw, (string)($_POST['password_confirm'] ?? ''));
    if (!$errors && q_val('SELECT id FROM users WHERE email = ?', [$v['email']])) {
        $errors[] = 'An account with this email already exists. Try logging in.';
    }
    if (!$errors) {
        q("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'member', 'pending')",
            [$v['name'], $v['email'], $v['phone'] ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
        $done = true;
    }
}
render('auth_register', ['errors' => $errors, 'v' => $v, 'done' => $done], 'Register');
