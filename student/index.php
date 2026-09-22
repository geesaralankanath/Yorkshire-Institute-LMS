<?php
ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
session_start();

if (!isset($_SESSION['student_id'])) {
    header('Location: signin.php');
    exit;
}
?>
