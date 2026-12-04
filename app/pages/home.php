<?php
require_once APP_ROOT . '/app/meeting_repo.php';

$next = q_one("SELECT * FROM meetings WHERE status = 'published' AND meeting_date >= CURDATE() ORDER BY meeting_date, number LIMIT 1");
$bundle = $next ? load_meeting_bundle((int)$next['id']) : null;
// Admin slides when any are showing, otherwise the built-in default slides.
render('home', ['club' => club(), 'bundle' => $bundle, 'slides' => showing_slides() ?: default_slides(club())], '');
