<?php
$u = require_admin();
render("message", ["heading" => "Admin", "text" => "Hello " . $u["name"]], "Admin");
