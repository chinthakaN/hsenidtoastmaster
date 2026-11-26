<?php
$upcoming = q_all("SELECT * FROM meetings WHERE status = 'published' AND meeting_date >= CURDATE() ORDER BY meeting_date, number");
$past = q_all("SELECT * FROM meetings WHERE status = 'published' AND meeting_date < CURDATE() ORDER BY meeting_date DESC, number DESC LIMIT 30");
render('meetings', compact('upcoming', 'past'), 'Meetings');
