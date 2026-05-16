<?php
include_once "chat_handler.php";

header('Content-Type: application/json');

$messages = getLastChatMessages();

echo json_encode($messages);
?>
