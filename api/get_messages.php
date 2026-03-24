<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$chatsFile = DATA_DIR . '/chats.json';
$allChats = loadJsonFile($chatsFile);

if (isset($allChats[$_SESSION['username']])) {
    $allChats[$_SESSION['username']]['unread_user'] = 0;
    saveJsonFile($chatsFile, $allChats);
    echo json_encode([
        'success' => true,
        'messages' => $allChats[$_SESSION['username']]['messages']
    ]);
} else {
    echo json_encode(['success' => true, 'messages' => []]);
}
