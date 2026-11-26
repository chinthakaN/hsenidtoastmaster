<?php
$officers = q_all("SELECT title, display_name, IF(show_phone_public = 1, phone, NULL) AS phone FROM club_officers WHERE display_name <> '' ORDER BY sort_order, id");
render('officers', ['officers' => $officers], 'Officers');
