<?php
if (is_post()) {
    logout();
    flash('info', 'You have logged out.');
}
redirect('home');
