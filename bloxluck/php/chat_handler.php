<?php
//Stop Direct Access to the File
if (get_included_files()[0] == __FILE__) {
    http_response_code(403);
    die('Forbidden');
}

include_once "database.php";

/**
 * Inserts a chat message into the database.
 * @param int $userId
 * @param string $displayname
 * @param int $rank
 * @param string $thumbnail
 * @param string $message
 * @return bool True on success, false on failure
 */
function insertChatMessage($userId, $displayname, $rank, $thumbnail, $message) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, displayname, rank, thumbnail, message, timestamp) VALUES (?, ?, ?, ?, ?, NOW())");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("isiss", $userId, $displayname, $rank, $thumbnail, $message);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

/**
 * Retrieves the last 15 chat messages from the database.
 * @return array Array of chat messages
 */
function getLastChatMessages() {
    global $conn;
    $result = $conn->query("SELECT user_id, displayname, rank, thumbnail, message FROM chat_messages ORDER BY timestamp DESC LIMIT 15");
    if (!$result) {
        return [];
    }
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    // Reverse to get chronological order
    return array_reverse($messages);
}
?>
