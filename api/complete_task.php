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

$sessionKey = 'task_start_' . $taskId;
if (!isset($_SESSION[$sessionKey])) {
    echo json_encode(['success' => false, 'error' => 'Task not started']);
    exit;
}

$elapsed = time() - $_SESSION[$sessionKey];
if ($elapsed < 35) {
    echo json_encode(['success' => false, 'error' => 'Please wait for the timer to finish']);
    exit;
}

$tasks = loadJsonFile(DATA_DIR . '/tasks.json');

$task = null;
foreach ($tasks as $t) {
    if ($t['id'] == $taskId && $t['is_active']) {
        $task = $t;
        break;
    }
}

if (!$task) {
    echo json_encode(['success' => false, 'error' => 'Task not found']);
    exit;
}

$user = getUserData($_SESSION['username']);
$completedTasks = isset($user['completed_tasks']) ? $user['completed_tasks'] : [];

if (in_array($taskId, $completedTasks)) {
    echo json_encode(['success' => false, 'error' => 'Task already completed']);
    exit;
}

$user['completed_tasks'][] = $taskId;
$user['coins'] = (isset($user['coins']) ? $user['coins'] : 0) + $task['reward'];
$user['total_coins'] = (isset($user['total_coins']) ? $user['total_coins'] : 0) + $task['reward'];

if (!isset($user['transactions'])) $user['transactions'] = [];
$user['transactions'][] = [
    'type' => 'task',
    'amount' => $task['reward'],
    'description' => 'Task completed: ' . $task['title'],
    'date' => date('Y-m-d H:i:s')
];

saveUserData($_SESSION['username'], $user);
unset($_SESSION[$sessionKey]);
echo json_encode(['success' => true, 'coins' => $task['reward']]);
