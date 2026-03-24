<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$taskId = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;

if (!$taskId) {
    echo json_encode(['success' => false, 'error' => 'Invalid task']);
    exit;
}

$_SESSION['task_start_' . $taskId] = time();
echo json_encode(['success' => true]);
