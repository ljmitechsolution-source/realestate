<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (current_user()) {
    redirect(BASE_PATH . '/dashboard.php');
}
redirect(BASE_PATH . '/login.php');

