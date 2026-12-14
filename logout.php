<?php
// logout.php - ends the session. Only a POST form can log out, so another website cannot do it for you.
require_once __DIR__ . '/includes/init.php';

require_post();
logout_user();
flash('success', 'You have been logged out.');
redirect('/');
