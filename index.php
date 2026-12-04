<?php
// Front controller: index.php?page=<name> → app/pages/<name>.php
require __DIR__ . '/app/bootstrap.php';

const PAGES = [
    // public
    'home', 'meetings', 'meeting', 'officers', 'contact', 'login', 'register', 'logout', 'setup',
    'agenda_print', 'agenda_docx', 'my_roles',
    // admin
    'admin', 'admin_users', 'admin_club', 'admin_officers', 'admin_templates', 'admin_template_edit',
    'admin_meetings', 'admin_meeting_edit', 'admin_slides',
];

$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !in_array($page, PAGES, true)) {
    not_found();
}

// Until the first admin exists, everything goes to the one-time setup page.
if ($page !== 'setup' && !admin_exists()) {
    redirect('setup');
}

if (is_post()) {
    // A body over post_max_size reaches PHP with $_POST and $_FILES emptied.
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('The file you sent is larger than the web server allows (' . e((string)ini_get('post_max_size'))
            . '). Go back and choose a smaller image.');
    }
    csrf_check();
}

require APP_ROOT . "/app/pages/$page.php";
