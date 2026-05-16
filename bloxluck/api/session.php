<?php
// api/session.php

// 1) Załaduj konfigurację i połączenie
$config = require __DIR__.'/config.php';
$dbCfg  = $config['db'];
$pdo    = new PDO(
    "mysql:host={$dbCfg['host']};
     dbname={$dbCfg['dbname']};
     charset={$dbCfg['charset']}",
    $dbCfg['user'],
    $dbCfg['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$secret = $config['webhook_secret'];

// 2) Pomocnicze funkcje
function bad($msg, $code=400) {
    http_response_code($code);
    echo json_encode(['error'=>$msg]);
    exit;
}

// 3) Routing po `action`
$action = $_REQUEST['action'] ?? '';
header('Content-Type: application/json');

switch ($action) {

  case 'create':
    // POST { userId, robloxUserId }
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['userId']) || empty($data['robloxUserId'])) {
      bad('Brakuje userId lub robloxUserId', 422);
    }
    $token = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare(
      "INSERT INTO session
         (userId, robloxUserId, type, status, token, createdAt)
       VALUES
         (?, ?, 'deposit', 'pending', ?, NOW())"
    );
    $stmt->execute([$data['userId'], $data['robloxUserId'], $token]);
    echo json_encode(['token'=>$token]);
    break;

  case 'start':
    // POST &token=…
    $token = $_GET['token'] ?? '';
    if (!$token) bad('Brakuje tokena',422);
    $stmt = $pdo->prepare(
      "UPDATE session
         SET status='processing'
       WHERE token=? AND status='pending'"
    );
    $stmt->execute([$token]);
    if ($stmt->rowCount() !== 1) bad('Niepoprawny token lub stan',404);
    echo json_encode(['status'=>'processing']);
    break;

  case 'status':
    // GET &token=…
    $token = $_GET['token'] ?? '';
    if (!$token) bad('Brakuje tokena',422);
    $stmt = $pdo->prepare(
      "SELECT status FROM session WHERE token=?"
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) bad('Nie znaleziono sesji',404);
    echo json_encode(['status'=>$row['status']]);
    break;

  case 'complete':
    // POST &token=… + JSON body { items: [123,456,…] }
    $token = $_GET['token'] ?? '';
    if (!$token) bad('Brakuje tokena',422);
    // Weryfikuj HMAC
    $signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $expected  = hash_hmac('sha256', $token, $secret);
    if (!hash_equals($expected, $signature)) {
      bad('Niepoprawny podpis',403);
    }
    // Pobierz dane
    $stmt = $pdo->prepare("SELECT id,userId FROM session WHERE token=?");
    $stmt->execute([$token]);
    $sess = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sess) bad('Nieznany token',404);

    $body = json_decode(file_get_contents('php://input'), true);
    $items = $body['items'] ?? [];
    // 1) Zaktualizuj status
    $pdo->prepare("UPDATE session SET status='done' WHERE id=?")
        ->execute([$sess['id']]);
    // 2) Dodaj do inventory
    $ins = $pdo->prepare(
      "INSERT INTO inventory (userId, assetId, sessionId)
       VALUES (?, ?, ?)"
    );
    foreach ($items as $assetId) {
      $ins->execute([$sess['userId'], $assetId, $sess['id']]);
    }
    echo json_encode(['status'=>'done']);
    break;

  default:
    bad('Nieznana akcja',400);
}
