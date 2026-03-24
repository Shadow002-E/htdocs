<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/fonctions.php';

requireLogin();
logoutUser();
header('Location: ' . BASE_URL . '/login.php');
exit;
