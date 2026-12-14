<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
session_start();
header('Location: index.php');
exit;
