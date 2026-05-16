<?php
include_once "chat_handler.php";

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

$userId = $data['userid'] ?? 0;
$displayname = $data['displayname'] ?? 'Unknown User';
$rank = $data['rank'] ?? 0;
$thumbnail = $data['thumbnail'] ?? 'img/default-profile.png';
$message = $data['message'] ?? '';

if (empty($message)) {
    http_response_code(400);
    echo json_encode(['error' => 'Empty message']);
    exit;
}

$success = insertChatMessage($userId, $displayname, $rank, $thumbnail, $message);

if ($success) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save message']);
}
?>
