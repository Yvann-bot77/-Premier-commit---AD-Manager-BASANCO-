<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
header('Location: /ad-manager/login.php');
exit;
