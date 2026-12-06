<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(app_base_url() . '/dashboard.php');
}
redirect(app_base_url() . '/login.php');
