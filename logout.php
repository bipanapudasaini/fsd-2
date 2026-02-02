<?php
// public/logout.php
require_once '../config/db.php';

if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
    exit();
}

session_destroy();
$_SESSION['message'] = 'Logged out successfully';
$_SESSION['message_type'] = 'success';
header('Location: index.php');
exit();
?>