<?php
if (current_user()) {
    redirect(is_admin() ? 'admin' : 'home');
}
$error = null;
$email = '';
if (is_post()) {
    $email = post('email');
    $error = attempt_login($email, (string)($_POST['password'] ?? ''));
    if ($error === null) {
        flash('success', 'Welcome back, ' . current_user(true)['name'] . '.');
        redirect(is_admin() ? 'admin' : 'home');
    }
}
render('auth_login', ['error' => $error, 'email' => $email], 'Log in');
