<?php
require_once __DIR__ . '/auth.php';
studentRequireAuth();
header('Location: dashboard.php');
exit;
?>
